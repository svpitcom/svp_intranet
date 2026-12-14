<?php
class NotificationController extends Controller
{
    public function index(): void
    {
        $user = $this->currentUser();
        $this->view('notifications/index', (new PortalNotification())->listing((int)$user['svp_user_id'], (int)$this->input('page', '1'), DccWorkspace::restricted($user)));
    }
    public function pm(int $id): void
    {
        try {
            $notice = (new PmUserReply())->notice($id,(int)$this->currentUser()['svp_user_id']);
            $this->view('notifications/pm', ['notice'=>$notice]);
        } catch (DomainException $e) {
            Session::flash('error',$e->getMessage());
            $this->redirect('/notifications');
        }
    }
    public function reply(int $id): void
    {
        try {
            (new PmUserReply())->send($id,$this->currentUser(),$this->input('reply',''));
            Session::flash('success','ส่งคำตอบให้ผู้ตรวจแล้ว');
        } catch (DomainException $e) {
            Session::flash('error',$e->getMessage());
        } catch (Throwable $e) {
            error_log('PM reply failed: '.$e->getCode());
            Session::flash('error','ส่งคำตอบไม่สำเร็จ กรุณาลองใหม่');
        }
        $this->redirect('/notifications/'.$id.'/pm');
    }
    public function read(): void
    {
        $user = $this->currentUser();
        (new PortalNotification())->markRead((int)$user['svp_user_id'], DccWorkspace::restricted($user));
        $this->redirect('/notifications');
    }
}
