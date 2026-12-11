<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - ไม่พบหน้าที่ต้องการ</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/style.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Arvo&family=Noto+Sans+Thai:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .page_404 {
            padding: 40px 0;
            background: #fff;
            min-height: 100vh;
            font-family: 'Arvo', 'Noto Sans Thai', serif;
        }

        .four_zero_four_bg {
            position: relative;
            height: 400px;
        }

        .four_zero_four_bg h1 {
            position: relative;
            z-index: 2;
            font-size: 80px;
            margin: 0;
            color: #333;
        }

        .four_zero_four_bg svg {
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 100%;
            max-width: 600px;
            height: auto;
        }

        .link_404 {
            color: #fff !important;
            padding: 10px 20px;
            background: #39ac31;
            margin: 20px 0;
            display: inline-block;
            text-decoration: none;
        }

        .link_404:hover {
            background: #2f8f29;
        }

        .contant_box_404 {
            margin-top: 20px;
        }

        /* แอนิเมชัน */
        .shake {
            transform-box: fill-box;
            transform-origin: center;
            animation: shake .12s linear infinite;
        }

        .glow {
            animation: flash .5s steps(1) infinite;
        }

        .bones {
            animation: flash .5s steps(1) infinite;
        }

        .face {
            animation: flashRev .5s steps(1) infinite;
        }

        .bolt {
            animation: flash .4s steps(1) infinite;
        }

        .bolt.b2 {
            animation-delay: .1s;
        }

        .bolt.b3 {
            animation-delay: .2s;
        }

        .bolt.b4 {
            animation-delay: .3s;
        }

        @keyframes shake {
            0% {
                transform: translate(-2px, 1px) rotate(-1deg);
            }

            25% {
                transform: translate(2px, -1px) rotate(1deg);
            }

            50% {
                transform: translate(-1px, -2px) rotate(-.5deg);
            }

            75% {
                transform: translate(1px, 2px) rotate(.5deg);
            }

            100% {
                transform: translate(-2px, 1px) rotate(-1deg);
            }
        }

        @keyframes flash {
            0% {
                opacity: 1;
            }

            50% {
                opacity: 0;
            }

            100% {
                opacity: 1;
            }
        }

        @keyframes flashRev {
            0% {
                opacity: 0;
            }

            50% {
                opacity: 1;
            }

            100% {
                opacity: 0;
            }
        }
    </style>
</head>

<body>
    <section class="page_404">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-sm-10 text-center">
                    <div class="four_zero_four_bg">
                        <h1>404</h1>

                        <svg viewBox="0 0 600 300" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="ผีโดนไฟฟ้าดูด">
                            <defs>
                                <filter id="glow" x="-50%" y="-50%" width="200%" height="200%">
                                    <feGaussianBlur stdDeviation="14" />
                                </filter>
                            </defs>

                            <!-- พุ่มไม้ -->
                            <g fill="#39ac31">
                                <ellipse cx="90" cy="268" rx="42" ry="28" />
                                <ellipse cx="130" cy="274" rx="30" ry="20" fill="#4cc443" />
                                <ellipse cx="520" cy="270" rx="38" ry="26" />
                                <ellipse cx="555" cy="276" rx="26" ry="18" fill="#4cc443" />
                            </g>

                            <!-- พื้น -->
                            <line x1="20" y1="290" x2="580" y2="290" stroke="#222" stroke-width="3" stroke-linecap="round" />

                            <!-- สายไฟ -->
                            <path d="M590 286 Q480 296 435 232 Q415 195 398 168" stroke="#333" stroke-width="4" fill="none" stroke-linecap="round" />

                            <!-- แสงเรืองรอง -->
                            <ellipse class="glow" cx="300" cy="195" rx="95" ry="105" fill="#ffd23f" filter="url(#glow)" />

                            <!-- ผี (สั่น) -->
                            <g class="shake">
                                <!-- แขน -->
                                <path d="M248 190 Q222 175 208 148" stroke="#ccc" stroke-width="18" fill="none" stroke-linecap="round" />
                                <path d="M248 190 Q222 175 208 148" stroke="#fff" stroke-width="13" fill="none" stroke-linecap="round" />
                                <path d="M352 190 Q378 182 398 168" stroke="#ccc" stroke-width="18" fill="none" stroke-linecap="round" />
                                <path d="M352 190 Q378 182 398 168" stroke="#fff" stroke-width="13" fill="none" stroke-linecap="round" />

                                <!-- ตัว -->
                                <path d="M240 272 L240 190 Q240 118 300 118 Q360 118 360 190 L360 272 Q345 256 330 272 Q315 256 300 272 Q285 256 270 272 Q255 256 240 272 Z"
                                    fill="#fff" stroke="#ccc" stroke-width="3" />

                                <!-- โครงกระดูก (วาบตอนช็อต) -->
                                <g class="bones" stroke="#333" stroke-width="3" fill="none" stroke-linecap="round">
                                    <line x1="300" y1="170" x2="300" y2="250" />
                                    <path d="M268 182 Q300 198 332 182" />
                                    <path d="M264 204 Q300 220 336 204" />
                                    <path d="M268 226 Q300 242 332 226" />
                                </g>

                                <!-- ตา ปาก -->
                                <g class="face">
                                    <g stroke="#222" stroke-width="4" stroke-linecap="round">
                                        <line x1="268" y1="146" x2="284" y2="162" />
                                        <line x1="284" y1="146" x2="268" y2="162" />
                                        <line x1="316" y1="146" x2="332" y2="162" />
                                        <line x1="332" y1="146" x2="316" y2="162" />
                                    </g>
                                    <ellipse cx="300" cy="178" rx="9" ry="12" fill="#222" />
                                </g>
                            </g>

                            <!-- สายฟ้า -->
                            <g fill="#ffd23f" stroke="#f2b705" stroke-width="2" stroke-linejoin="round">
                                <polygon class="bolt" points="190,95 210,95 198,122 214,122 184,165 192,130 176,130" />
                                <polygon class="bolt b2" points="412,100 432,100 420,126 436,126 406,168 414,134 398,134" />
                                <polygon class="bolt b3" points="196,205 212,205 204,225 216,225 192,255 198,232 186,232" />
                                <polygon class="bolt b4" points="392,215 408,215 400,235 412,235 388,265 394,242 382,242" />
                            </g>
                        </svg>
                    </div>

                    <div class="contant_box_404">
                        <p class="text-muted">ไม่พบหน้าที่คุณต้องการ!</p>
                        <a href="<?= APP_URL ?>/" class="link_404">กลับหน้าแรก</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>

</html>