<?php
// Local multipart upload tests. Only a disposable SQLite database and fixture images are used.
if (!in_array(PHP_SAPI, ['cli', 'cli-server'], true)) exit;
if (PHP_SAPI === 'cli-server') {
    define('BASE_PATH', getenv('SVP_PHOTO_TEST_ROOT') ?: throw new RuntimeException('Missing test path'));
    require __DIR__.'/../app/Core/Model.php';
    require __DIR__.'/../app/Models/User.php';
    require __DIR__.'/../app/Core/FileUploader.php';
    require __DIR__.'/../app/Core/UserPhotos.php';
    class TestPhotoPDO extends PDO {
        public function prepare(string $query, array $options=[]): PDOStatement|false {
            return parent::prepare(str_replace(' FOR UPDATE','',$query), $options);
        }
    }
    class Database {
        public static function connect(): PDO {
            static $db;
            return $db ??= new TestPhotoPDO('sqlite:'.BASE_PATH.'/test.db');
        }
    }
    $db=Database::connect();
    $db->exec('CREATE TABLE IF NOT EXISTS users(svp_user_id INTEGER PRIMARY KEY, username TEXT UNIQUE, photo_1 TEXT, photo_2 TEXT, photo_3 TEXT)');
    try {
        $action=$_POST['action'];
        UserPhotos::save($action==='create'?null:1, $action==='create'?['username'=>'fixture']:[], $action==='delete');
        $row=(new User())->findById(1);
        $viewer=['svp_user_id'=>2,'user_role'=>'user'];
        echo json_encode([$row?UserPhotos::primary($row):0, count(glob(UserPhotos::FOLDER.'/*')),
            $row && UserPhotos::canView($viewer,$row,2),$row && UserPhotos::canView(['svp_user_id'=>1,'user_role'=>'user'],$row,3)]);
    } catch (Throwable $e) {
        http_response_code(422);
        echo json_encode(['failed',count(glob(UserPhotos::FOLDER.'/*'))]);
    }
    return;
}
$dir=sys_get_temp_dir().'/svp-photos-'.bin2hex(random_bytes(8));
mkdir($dir);
$socket=stream_socket_server('tcp://127.0.0.1:0');
$address=stream_socket_get_name($socket,false);
fclose($socket);
putenv('SVP_PHOTO_TEST_ROOT='.$dir);
$proc=proc_open([PHP_BINARY,'-d','upload_tmp_dir="'.str_replace('\\','/',realpath($dir)).'"','-S',$address,__FILE__],[0=>['pipe','r'],1=>['file',$dir.'/log','a'],2=>['file',$dir.'/log','a']],$pipes);
try {
    fclose($pipes[0]);
    for($i=0;$i<60;$i++){
        if($connection=@stream_socket_client('tcp://'.$address,$errno,$error,0.1)){fclose($connection);break;}
        usleep(50000);
    }
    file_put_contents($dir.'/pic.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    file_put_contents($dir.'/fake.png','invalid image');
    $pic=new CURLFile($dir.'/pic.png');
    $send=static function($action,$fields,$expected)use($address){
        $curl=curl_init('http://'.$address.'/');
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_POSTFIELDS=>['action'=>$action]+$fields]);
        $body=curl_exec($curl);
        if(json_decode($body,true)!==$expected)throw new RuntimeException($action.' failed: '.$body);
    };
    $send('create',['photo_1'=>$pic,'photo_2'=>$pic,'photo_3'=>$pic],[1,3,false,true]);
    $send('edit',['photo_4'=>$pic],['failed',3]);
    $send('edit',['photo_1'=>$pic,'photo_2'=>new CURLFile($dir.'/fake.png')],['failed',3]);
    $send('create',['photo_1'=>$pic],['failed',3]);
    $send('edit',['remove_photo_1'=>1,'photo_3'=>$pic],[2,2,true,true]);
    $send('delete',[],[0,0,false,false]);
    echo "PASS: 3 uploads, limit, visibility, invalid image, rollback, replace, remove, delete\n";
} finally {
    proc_terminate($proc);proc_close($proc);
    foreach(glob($dir.'/uploads/user_photos/*') as $file)unlink($file);
    foreach(['uploads/user_photos','uploads'] as $sub)if(is_dir($dir.'/'.$sub))rmdir($dir.'/'.$sub);
    foreach(glob($dir.'/*') as $file)if(is_file($file))unlink($file);
    rmdir($dir);
}
