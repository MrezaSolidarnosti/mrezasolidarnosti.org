<?php if(isset($block)): ?>
    <div id="profileContent">
        <div id="profileHeroText">
            <?php
                $title = $this->t('Donirate za obrazovanje i za Barič');
                //@TODO check link for en
            ?>
            <h1><?=$title?></h1>
            <p><?=$this->t('Na ovoj stranici možete menjati načine svojih donacija. Mesečne instrukcije se generišu svakog ponedeljka i četvrtka.');?>
                <?=$this->t('Pročitaj više');?> <a href="/kako-funkcionise-mreza"><?=$this->t('ovde');?></a></p>
            <?php if (isset($block['existingProjectId']) && $block['existingProjectId']): ?>
            <p><?=$this->t('Vaše trenutno opredeljenje je za: ');?> <b><?=$block['existingProjectName']?></b></p>
            <?php endif;?>
        </div>
        <div id="projectsProfile">
            <div class="project" data-id="1" id="education" data-title="<?=$this->t('Hvala što ste izabrali da donirate za Mrežu solidarnosti za obrazovanje i za Barič')?>">
                <div class="projectLogo">
                    <svg width="140" height="43" viewBox="0 0 140 43" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <g clip-path="url(#clip0_640_5610)">
                            <path d="M22.8049 20.048V23.8734C22.8049 21.7775 21.1383 20.0804 19.0469 20.048H22.8049Z" fill="#F9F3DC"/>
                            <path d="M19.3871 27.6987H18.6022C18.6022 27.6987 18.5538 27.6879 18.5269 27.6826H18.6022C16.6882 27.494 15.1828 25.8507 15.1774 23.8788C15.1774 21.7883 16.8656 20.0911 18.9355 20.0642H3.8172C1.71505 20.0642 0 21.7775 0 23.8895C0 26.0016 1.70968 27.7149 3.8172 27.7149H9.40323L1.11828 36.47C-0.376344 37.9517 -0.360215 40.3816 1.11828 41.8794C2.59677 43.3772 5.02151 43.3772 6.51613 41.8794L15.1774 32.7471V39.1747C15.1774 41.2813 16.8871 43.0001 18.9946 43.0001C21.1022 43.0001 22.8118 41.2867 22.8118 39.1747V23.8949C22.8118 25.8723 21.3172 27.5155 19.3871 27.7041V27.6987Z" fill="#F9F3DC"/>
                            <path d="M37.9989 23.8572C37.9989 25.9638 36.2892 27.6825 34.1817 27.6825H19.3806C21.3107 27.4939 22.8053 25.8507 22.8053 23.8734C22.8053 21.896 21.1387 20.0803 19.0473 20.048H18.9182C16.843 20.075 15.1602 21.7775 15.1602 23.8734V8.56123C15.1602 6.43844 16.8698 4.7359 18.9774 4.7359C21.0849 4.7359 22.7946 6.44922 22.7946 8.56123V14.9727L31.4559 5.8404C32.9505 4.34259 35.3752 4.34259 36.8537 5.8404C38.3483 7.3382 38.3483 9.7681 36.8537 11.2497L28.5688 20.0049H34.1548C36.2569 20.0049 37.972 21.7182 37.972 23.8302L37.9989 23.8572Z" fill="#F9F3DC"/>
                            <path d="M19.3865 27.6825C19.2575 27.6825 19.1231 27.6987 18.994 27.6987C18.865 27.6987 18.7306 27.6987 18.6016 27.6825H19.3865Z" fill="#F9F3DC"/>
                            <path d="M47.3604 3.20035H50.5969L50.5109 5.33931H50.5271C50.9034 4.00313 51.7314 3.07104 53.2529 3.07104C54.7744 3.07104 55.7314 3.82534 55.9357 5.23694H55.9518C56.2851 3.96003 57.1722 3.07104 58.6776 3.07104C60.183 3.07104 61.4034 4.17554 61.4034 6.1367V11.2982H58.1668V6.95026C58.1668 6.19597 57.8174 5.77033 57.1937 5.77033C56.5701 5.77033 55.9625 6.32527 55.9625 7.48365V11.2928H52.726V6.94487C52.726 6.19058 52.4088 5.76494 51.7529 5.76494C51.0969 5.76494 50.5647 6.34683 50.5647 7.52675V11.2928H47.3281V3.20035H47.355H47.3604Z" fill="#F9F3DC"/>
                            <path d="M62.957 3.20035H66.1936L66.0914 5.46861H66.1183C66.4517 4.03007 67.2205 3.07104 68.7742 3.07104C70.328 3.07104 71.3011 4.11628 71.3011 6.29833C71.3011 8.48039 71.2581 7.70994 71.2151 8.17329H68.4301C68.457 7.79614 68.457 7.35973 68.457 7.11189C68.457 6.1798 68.1076 5.80266 67.5162 5.80266C66.9248 5.80266 66.1936 6.47074 66.1936 7.90929V11.3144H62.957V3.21113V3.19496V3.20035Z" fill="#F9F3DC"/>
                            <path d="M78.5365 6.16365C78.5365 5.42013 78.0742 5.04298 77.2892 5.04298C76.5043 5.04298 76.0419 5.40397 75.8968 6.36838H78.5365V6.15287V6.16903V6.16365ZM81.3107 7.70456H75.8699C75.9559 8.86832 76.4236 9.30473 77.3054 9.30473C78.1871 9.30473 78.4935 9.01379 78.5527 8.31338H81.3215C81.2946 10.2314 79.8699 11.4114 77.1709 11.4114C74.472 11.4114 72.6172 9.74114 72.6172 7.31125C72.6172 4.88135 74.3753 3.0495 77.2032 3.0495C80.0312 3.0495 81.3215 4.32641 81.3215 6.9341V7.68839L81.3054 7.70456H81.3107Z" fill="#F9F3DC"/>
                            <path d="M82.9785 0H85.7043L86.2581 1.3254H86.285L86.8388 0H89.5646L87.9086 2.473H84.6022L82.9463 0H82.9732H82.9785ZM82.457 9.36399L85.9248 5.67335V5.64641H82.5861V3.20574H89.957V5.11302L86.4624 8.85215L89.957 8.86831V11.309H82.457V9.37477V9.36399Z" fill="#F9F3DC"/>
                            <path d="M96.7622 8.37265V8.15714H95.0955C94.5579 8.15714 94.2407 8.42114 94.2407 8.80906C94.2407 9.19699 94.6331 9.57952 95.2837 9.57952C95.9342 9.57952 96.7622 9.14311 96.7622 8.35649V8.37265ZM91.2944 9.0569C91.2944 7.77999 92.1654 6.84791 94.1654 6.84791H96.746V6.24986C96.746 5.49557 96.3536 5.1723 95.4987 5.1723C94.6439 5.1723 94.3805 5.50635 94.3805 6.06129C94.3805 6.61623 94.3805 6.22292 94.3966 6.39533H91.5686C91.5418 6.2337 91.5256 6.03435 91.5256 5.85655C91.5256 4.14323 92.8912 3.06567 95.66 3.06567C98.4288 3.06567 99.9826 4.37491 99.9826 6.52464V11.2928H96.746C96.7891 10.9426 96.8482 10.2584 96.8482 9.75193H96.8321C96.5848 10.7702 95.7891 11.4221 94.2783 11.4221C92.7676 11.4221 91.2891 10.4631 91.2891 9.06768V9.05151L91.2944 9.0569Z" fill="#F9F3DC"/>
                            <path d="M47.6773 21.6374H48.8816C48.8816 22.715 49.5321 23.3507 51.2149 23.3507C52.8977 23.3507 53.6826 22.8443 53.6826 21.9715C53.6826 21.0986 53.5805 21.3303 53.1773 21.1256C52.8009 20.9532 51.9461 20.8508 50.9568 20.7484C49.6342 20.6299 48.8224 20.4737 48.3439 20.1073C47.8923 19.7732 47.6773 19.1914 47.6773 18.5933C47.6773 17.0686 49.0697 16.0772 51.231 16.0772C53.3923 16.0772 54.6719 17.1386 54.6719 18.9543H53.4514C53.4353 17.7474 52.7095 17.1817 51.274 17.1817C49.8385 17.1817 48.9837 17.6882 48.9837 18.4909C48.9837 19.2937 49.0267 19.2183 49.5052 19.4069C49.8977 19.5685 50.6934 19.6709 51.7687 19.784C53.0321 19.9133 53.6557 20.0319 54.2041 20.339C54.7418 20.6461 54.9998 21.271 54.9998 21.8799C54.9998 23.4639 53.6934 24.4229 51.2418 24.4229C48.7902 24.4229 47.6719 23.146 47.6719 21.5889V21.632L47.6773 21.6374Z" fill="#F9F3DC"/>
                            <path d="M63.5053 20.312C63.5053 18.4801 62.43 17.2894 60.7203 17.2894C59.0106 17.2894 57.9354 18.4694 57.9354 20.312C57.9354 22.1546 59.0106 23.2914 60.7203 23.2914C62.43 23.2914 63.5053 22.1277 63.5053 20.312ZM56.6289 20.312C56.6289 17.7528 58.2096 16.1095 60.7203 16.1095C63.2311 16.1095 64.8117 17.7528 64.8117 20.312C64.8117 22.8712 63.2311 24.4875 60.7203 24.4875C58.2096 24.4875 56.6289 22.8604 56.6289 20.312Z" fill="#F9F3DC"/>
                            <path d="M66.8594 12.9846H68.1658V24.3421H66.8594V12.9846ZM70.6336 16.2442H71.94V24.3421H70.6336V16.2442ZM70.5744 13.5503H71.983V15.2098H70.5744V13.5503Z" fill="#F9F3DC"/>
                            <path d="M80.9629 20.3874V19.978C80.9629 18.3347 79.8285 17.2895 78.0489 17.2895C76.2693 17.2895 75.2801 18.5556 75.2801 20.242C75.2801 21.9283 76.3553 23.2968 78.022 23.2968C79.6887 23.2968 80.9521 22.16 80.9521 20.3874H80.9682H80.9629ZM73.9844 20.242C73.9844 17.8282 75.4951 16.1149 77.9467 16.1149C80.3984 16.1149 80.6618 16.7992 80.9629 17.8767H80.979V12.99H82.2855V24.3475H80.979C81.022 23.6201 81.0381 22.9089 81.065 22.1816H81.0381C80.7317 23.577 79.6457 24.4768 77.8446 24.4768C76.0435 24.4768 74.0005 22.7742 74.0005 20.2474H73.9844V20.242Z" fill="#F9F3DC"/>
                            <path d="M90.5706 20.9531V20.8346H87.3931C86.0706 20.8346 85.5491 21.2279 85.5491 22.0145C85.5491 22.8011 86.3017 23.3507 87.5813 23.3507C89.4093 23.3507 90.5706 22.4186 90.5706 20.937V20.9531ZM84.3125 22.0145C84.3125 20.8669 85.1082 19.8756 87.2749 19.8756H90.5706V19.2775C90.5706 17.8821 89.7587 17.214 88.1028 17.214C86.4469 17.214 85.7964 17.7689 85.7964 18.8734C85.7964 19.9779 85.7964 19.0351 85.8125 19.1644H84.6082C84.5921 19.0458 84.5813 18.8142 84.5813 18.6687C84.5813 17.0524 85.9577 16.0933 88.1512 16.0933C90.3448 16.0933 91.8931 17.2732 91.8931 19.396V24.342H90.5867C90.6028 23.9649 90.6297 23.2052 90.6566 22.424H90.6405C90.3663 23.674 89.3501 24.4767 87.334 24.4767C85.3179 24.4767 84.3448 23.5446 84.3448 22.0199H84.3179L84.3125 22.0145Z" fill="#F9F3DC"/>
                            <path d="M94.0898 16.2442H95.3963L95.3694 18.5825H95.3855C95.7619 17.1709 96.5898 16.1095 98.3318 16.1095C100.074 16.1095 101.117 17.3164 101.117 19.2775C101.117 21.2387 101.074 20.4251 101.031 20.7161H99.8425C99.8694 20.4682 99.9017 20.0641 99.9017 19.5523C99.9017 18.0545 99.3479 17.284 98.0146 17.284C96.6812 17.284 95.4017 18.7226 95.4017 20.743V24.3367H94.0952V16.2388L94.0898 16.2442Z" fill="#F9F3DC"/>
                            <path d="M103.075 16.2442H104.381L104.354 18.4262H104.37C104.806 17.0146 105.935 16.1149 107.865 16.1149C109.795 16.1149 111.247 17.3487 111.247 19.2829V24.342H109.94V19.5577C109.94 18.1784 109.155 17.2894 107.413 17.2894C105.671 17.2894 104.365 18.4262 104.365 20.3551V24.3366H103.059V16.2388H103.075V16.2442Z" fill="#F9F3DC"/>
                            <path d="M120.005 20.312C120.005 18.4801 118.93 17.2894 117.22 17.2894C115.511 17.2894 114.435 18.4694 114.435 20.312C114.435 22.1546 115.511 23.2914 117.22 23.2914C118.93 23.2914 120.005 22.1277 120.005 20.312ZM113.129 20.312C113.129 17.7528 114.71 16.1095 117.22 16.1095C119.731 16.1095 121.312 17.7528 121.312 20.312C121.312 22.8712 119.731 24.4875 117.22 24.4875C114.71 24.4875 113.129 22.8604 113.129 20.312Z" fill="#F9F3DC"/>
                            <path d="M122.837 21.6374H124.042C124.042 22.715 124.692 23.3507 126.375 23.3507C128.058 23.3507 128.843 22.8443 128.843 21.9715C128.843 21.0986 128.741 21.3303 128.337 21.1256C127.961 20.9532 127.106 20.8508 126.117 20.7484C124.794 20.6299 123.983 20.4737 123.504 20.1073C123.069 19.7732 122.837 19.1914 122.837 18.5933C122.837 17.0686 124.23 16.0772 126.391 16.0772C128.552 16.0772 129.832 17.1386 129.832 18.9543H128.628C128.612 17.7474 127.886 17.1817 126.45 17.1817C125.015 17.1817 124.16 17.6882 124.16 18.4909C124.16 19.2937 124.203 19.2183 124.681 19.4069C125.074 19.5685 125.87 19.6709 126.945 19.784C128.208 19.9133 128.832 20.0319 129.38 20.339C129.918 20.6461 130.176 21.271 130.176 21.8799C130.176 23.4639 128.87 24.4229 126.418 24.4229C123.966 24.4229 122.848 23.146 122.848 21.5889L122.832 21.632L122.837 21.6374Z" fill="#F9F3DC"/>
                            <path d="M132.544 21.3734V17.3918H131.211V16.2442H132.286C132.55 16.2442 132.646 16.1149 132.679 15.6893L132.738 14.4124H133.856V16.2442H136.786V17.3918H133.856V21.2872C133.856 22.521 134.249 23.2483 135.469 23.2483C136.689 23.2483 136.544 23.146 136.732 23.0867V24.2074C136.485 24.3097 136.007 24.4121 135.356 24.4121C133.399 24.4121 132.555 23.1621 132.555 21.3734H132.544Z" fill="#F9F3DC"/>
                            <path d="M138.651 16.2442H139.958V24.342H138.651V16.2442ZM138.598 13.5503H140.006V15.2097H138.598V13.5503Z" fill="#F9F3DC"/>
                            <path d="M77.4782 32.7578L76.3438 32.8171L76.419 34.2934L77.6126 34.2287C78.161 34.2018 78.4298 33.9378 78.4029 33.4529C78.3814 32.9895 78.0749 32.7255 77.4728 32.7578H77.4782Z" fill="#F9F3DC"/>
                            <path d="M94.8118 31.7773C93.9839 31.8204 93.3871 32.4669 93.4409 33.5121C93.4946 34.5735 94.1559 35.1716 94.9892 35.1285C95.8172 35.0854 96.414 34.4227 96.3602 33.3613C96.3065 32.316 95.6452 31.7342 94.8172 31.7773H94.8118Z" fill="#F9F3DC"/>
                            <path d="M83.2091 32.4992L82.5586 34.8375L84.1177 34.7567L83.2253 32.4992H83.2091Z" fill="#F9F3DC"/>
                            <path d="M72.7298 33.5552C72.7083 33.1619 72.4341 32.9356 71.8696 32.968L70.875 33.0218L70.9395 34.2503L72.0309 34.191C72.504 34.1694 72.7513 33.9431 72.7352 33.5552H72.7298Z" fill="#F9F3DC"/>
                            <path d="M65.7571 33.2858C64.9292 33.3289 64.3324 33.9754 64.3862 35.0207C64.4399 36.0821 65.1012 36.6801 65.9346 36.637C66.7625 36.5939 67.3593 35.9312 67.3055 34.8698C67.2518 33.8246 66.5905 33.2427 65.7625 33.2858H65.7571Z" fill="#F9F3DC"/>
                            <path d="M57.0045 33.8569L56.3594 36.2006L57.9131 36.1198L57.0207 33.8569H57.0045Z" fill="#F9F3DC"/>
                            <path d="M72.1163 34.983L70.9766 35.0423L71.0464 36.3785L72.2185 36.3192C72.697 36.2922 72.9604 36.0067 72.9389 35.5595C72.9174 35.1931 72.6217 34.9615 72.1163 34.983Z" fill="#F9F3DC"/>
                            <path d="M106.036 31.3139L105.391 33.6522L106.944 33.5714L106.052 31.3139H106.036Z" fill="#F9F3DC"/>
                            <path d="M131.197 31.4217C131.009 27.7526 127.886 24.9347 124.224 25.1233L48.9501 29.0295C45.2888 29.218 42.477 32.3484 42.6652 36.0174C42.8533 39.6865 45.977 42.5043 49.6383 42.3158L124.912 38.4096C128.574 38.2211 131.386 35.0907 131.197 31.4217ZM49.3856 38.4527L49.3426 37.5907L51.934 34.0994V34.0832L49.2136 34.2233L49.1598 33.1942L53.4877 32.9679L53.5361 33.9108L50.9931 37.3213V37.3375L53.6813 37.1974L53.7351 38.2264L49.3802 38.4527H49.3856ZM58.6383 37.9732L58.2243 36.9226L56.1275 37.0303L55.8265 38.1187L54.4877 38.1887L56.2404 32.8279L57.8641 32.7417L60.1598 37.8924L58.6383 37.9732ZM65.9824 37.6715C64.3964 37.7523 63.1168 36.8041 63.0254 35.0854C62.9394 33.399 64.1168 32.3376 65.7028 32.2568C67.2888 32.1759 68.5684 33.108 68.6544 34.7944C68.7458 36.5131 67.5684 37.5907 65.9824 37.6715ZM72.2673 37.262L69.7888 37.3913L69.52 32.1328L71.8318 32.0143C73.0684 31.9497 73.8265 32.4238 73.8695 33.2858C73.9017 33.8677 73.6437 34.2987 73.1759 34.4496C73.7458 34.5573 74.1544 34.9614 74.1867 35.6241C74.2351 36.5885 73.5899 37.192 72.2673 37.262ZM78.4985 36.9388L78.434 35.6672C78.4071 35.1877 78.2243 34.9884 77.7297 35.0153L76.4609 35.08L76.563 37.0357L75.2566 37.1058L74.9877 31.8473L77.434 31.718C78.8211 31.6479 79.6007 32.1813 79.649 33.1727C79.6813 33.8462 79.4179 34.2826 78.934 34.4496V34.4658C79.4609 34.5573 79.7136 34.9614 79.7404 35.5541L79.8103 36.8633L78.5039 36.9334L78.4985 36.9388ZM84.8426 36.6101L84.4286 35.5595L82.3318 35.6672L82.0308 36.7556L80.6921 36.8256L82.4447 31.4648L84.0738 31.3785L86.3695 36.5293L84.848 36.6101H84.8426ZM87.0953 36.497L87.0523 35.6349L89.6437 32.1436V32.1275L86.9232 32.2675L86.8695 31.2385L91.1974 31.0122L91.2458 31.955L88.7028 35.3655V35.3817L91.391 35.2416L91.4447 36.2707L87.0899 36.497H87.0953ZM95.0361 36.1629C93.4501 36.2437 92.1706 35.2955 92.0792 33.5768C91.9931 31.8904 93.1705 30.829 94.7566 30.7482C96.3426 30.6674 97.6222 31.5994 97.7082 33.2858C97.7996 35.0045 96.6222 36.0821 95.0361 36.1629ZM100.267 35.8127L98.0039 30.662L99.4931 30.5865L101.106 34.6058H101.122L102.283 30.4465L103.622 30.3764L101.891 35.7373L100.267 35.8235V35.8127ZM107.671 35.4248L107.257 34.3742L105.16 34.4819L104.859 35.5703L103.52 35.6403L105.273 30.2794L106.896 30.1932L109.192 35.344L107.671 35.4248ZM113.671 35.1177L111.079 31.1684H111.068L111.31 35.2416L110.085 35.3063L109.81 30.0478L111.692 29.9508L113.929 33.3774H113.934L113.714 29.8484L114.939 29.7838L115.214 35.0423L113.665 35.1231L113.671 35.1177ZM118.289 34.956C116.934 35.0261 116.24 34.3149 116.171 33.0003C116.154 32.7363 116.154 32.4022 116.154 32.2244L117.283 32.1652C117.294 32.3322 117.3 32.6447 117.31 32.8817C117.343 33.5444 117.611 33.9539 118.187 33.927C118.671 33.9 119.004 33.4852 118.961 32.6447L118.805 29.579L120.111 29.509L120.262 32.4507C120.343 34.0563 119.622 34.886 118.283 34.956H118.289ZM121.472 34.7082L121.197 29.4497L124.912 29.2558L124.966 30.2848L122.558 30.4087L122.617 31.5887L124.482 31.4917L124.525 32.2891L122.66 32.3861L122.724 33.5983L125.203 33.469L125.257 34.4981L121.472 34.6974V34.7082Z" fill="#F9F3DC"/>
                        </g>
                        <defs>
                            <clipPath id="clip0_640_5610">
                                <rect width="140" height="43" fill="white"/>
                            </clipPath>
                        </defs>
                    </svg>

                </div>
                <div class="projectTitle">
                    <span><?=$this->t('Mreža solidarnosti')?></span>
                    <h2><?=$this->t('Za obrazovanje')?></h2>
                </div>
                <div class="projectDescription">
                    <?=$this->t('Podrška nastavnicima, profesorima, saradnicima koji su zbog svog angažmana ostali bez dela zarade ili podrške.')?>
                </div>
                <?php // Barič has no project of its own: education donations also reach
                      // donors hit by the explosion (they are registered as beneficiaries). ?>
                <div class="baricSupport">
                    <span class="baricSupportIcon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.9 4.5 7.3 4.5c2 0 3.6 1.1 4.7 2.7 1.1-1.6 2.7-2.7 4.7-2.7 3.4 0 5.7 3.3 4.5 6.7-1.7 4.7-9.2 9.3-9.2 9.3z" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <div class="baricSupportText">
                        <span class="baricSupportLabel"><?=$this->t('Podrška za Barič')?></span>
                        <strong><?=$this->t('Uključuje i pomoć za Barič')?></strong>
                        <p><?=$this->t('Odabirom ovog pravca vaša donacija ide i ljudima pogođenim eksplozijom u Bariču.')?></p>
                    </div>
                </div>
                <button class="showForm"><?=$this->t('Izaberi')?></button>
            </div>
        </div>
        <div id="projectTooltip">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2ZM12 4C7.58172 4 4 7.58172 4 12C4 16.4183 7.58172 20 12 20C16.4183 20 20 16.4183 20 12C20 7.58172 16.4183 4 12 4ZM12 11C12.5523 11 13 11.4477 13 12V15H13.5C14.0523 15 14.5 15.4477 14.5 16C14.5 16.5523 14.0523 17 13.5 17H10.5C9.94772 17 9.5 16.5523 9.5 16C9.5 15.4477 9.94772 15 10.5 15H11V13H10.5C9.94772 13 9.5 12.5523 9.5 12C9.5 11.4477 9.94772 11 10.5 11H12ZM11.75 7C12.4404 7 13 7.55964 13 8.25C13 8.94036 12.4404 9.5 11.75 9.5C11.0596 9.5 10.5 8.94036 10.5 8.25C10.5 7.55964 11.0596 7 11.75 7Z" fill="#262185"/>
            </svg>
            <p><?=$this->t('Kako bi izmenili vrstu i način donacije, ponovo izaberite pravac podrške.')?></p>
        </div>
    </div>
    <form id="donationForm" action="/donor/updateDonationData" method="post">
        <div class="messagesContainer">

        </div>
        <?=$this->formToken()?>
        <?php
            $changeTitle = $this->t('Izmenite pravac podrške za koji želite da donirate');
        ?>
        <input type="hidden" name="project" id="projectInput">
        <div id="donationFormTopBar">
            <div id="backToProfile">
                <svg width="29" height="29" viewBox="0 0 29 29" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2.79747 11.9216L11.5353 2.68437C12.7774 1.37122 14.8539 1.33551 16.1633 2.60477L16.1642 2.64039C17.4737 3.90965 17.5285 6.01119 16.2863 7.32434L12.9883 10.811L23.3162 10.9095C25.1197 10.8696 26.6278 12.3314 26.6756 14.1658C26.732 15.9912 25.3014 17.5035 23.4889 17.5347L12.7034 17.444L16.686 21.3043C17.9954 22.5736 18.0502 24.6751 16.8081 25.9883C15.566 27.3014 13.4994 27.3468 12.18 26.0679L0.30463 14.557L2.79747 11.9216Z" fill="#262185"/>
                </svg>
                <span><?=$changeTitle?></span>
            </div>
            <div id="closeForm">
                <svg width="66" height="66" viewBox="0 0 66 66" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M21.2676 16.2635C19.8836 14.8795 17.6474 14.8795 16.2635 16.2635C14.8795 17.6474 14.8795 19.8836 16.2635 21.2676L27.5228 32.5269L16.2635 43.7862C14.8795 45.1702 14.8795 47.4064 16.2635 48.7904C17.6474 50.1743 19.8836 50.1743 21.2676 48.7904L32.5269 37.5311L43.7862 48.7904C45.1702 50.1743 47.4064 50.1743 48.7904 48.7904C50.1743 47.4064 50.1743 45.1702 48.7904 43.7862L37.5311 32.5269L48.7904 21.2676C50.1743 19.8836 50.1743 17.6474 48.7904 16.2635C47.4064 14.8795 45.1702 14.8795 43.7862 16.2635L32.5269 27.5228L21.2676 16.2635Z" fill="#262185"/>
                </svg>
            </div>
        </div>
        <div id="donationFormInner">
            <div id="donationFormLogo">

            </div>
            <h2></h2>
            <div class="baricSupport">
                <span class="baricSupportIcon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.9 4.5 7.3 4.5c2 0 3.6 1.1 4.7 2.7 1.1-1.6 2.7-2.7 4.7-2.7 3.4 0 5.7 3.3 4.5 6.7-1.7 4.7-9.2 9.3-9.2 9.3z" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
                    </svg>
                </span>
                <div class="baricSupportText">
                    <span class="baricSupportLabel"><?=$this->t('Podrška za Barič')?></span>
                    <strong><?=$this->t('Vaša donacija uključuje i pomoć za Barič')?></strong>
                    <p><?=$this->t('Donacijom za obrazovanje pomažete i ljudima pogođenim eksplozijom u Bariču. Ne morate ništa posebno da birate – instrukcije za uplatu stižu kao i do sada.')?></p>
                </div>
            </div>
            <p id="donationFormDescription">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2ZM12 4C7.58172 4 4 7.58172 4 12C4 16.4183 7.58172 20 12 20C16.4183 20 20 16.4183 20 12C20 7.58172 16.4183 4 12 4ZM12 11C12.5523 11 13 11.4477 13 12V15H13.5C14.0523 15 14.5 15.4477 14.5 16C14.5 16.5523 14.0523 17 13.5 17H10.5C9.94772 17 9.5 16.5523 9.5 16C9.5 15.4477 9.94772 15 10.5 15H11V13H10.5C9.94772 13 9.5 12.5523 9.5 12C9.5 11.4477 9.94772 11 10.5 11H12ZM11.75 7C12.4404 7 13 7.55964 13 8.25C13 8.94036 12.4404 9.5 11.75 9.5C11.0596 9.5 10.5 8.94036 10.5 8.25C10.5 7.55964 11.0596 7 11.75 7Z" fill="#262185"/>
                </svg>
                <span><?=$this->t('Ovde možete uneti informacije o frekvenciji, iznosu i načinima na koje možete izvršiti donaciju. Kada bude bilo potrebe, sistem će Vam poslati instrukcije za uplatu, koje će se nalaziti na stranici Instrukcije za uplatu.')?></span>
            </p>
            <div id="donationFormFields">
                <?php
                    // A mode switch, not a form field: it swaps which action the form performs
                    // and which set of amounts is on screen, so the two never share values.
                    // Always rendered — hasUnmetNeeds is only a hint here, because it cannot
                    // know which project and payment types the donor is about to pick. The
                    // authoritative answer comes from the submit, which reports exactly which
                    // condition blocked the allocation.
                    $monthlyLabel = $this->t('Sačuvaj mesečnu donaciju');
                    $monthlyInfo = $this->t('Kod mesečne donacije sistem sam generiše instrukcije na osnovu sačuvanog izbora kada se ukaže potreba.');
                    $oneTimeInfo = $this->t('Jednokratna instrukcija se kreira odmah i ne menja vašu mesečnu donaciju.');
                    if (empty($block['hasUnmetNeeds'])) {
                        $oneTimeInfo .= ' ' . $this->t('Trenutno nema otvorenih potreba, pa instrukcija možda neće biti kreirana.');
                    }
                ?>
                <div class="donationCard">
                    <fieldset>
                        <legend><?=$this->t('Vrsta donacije')?></legend>
                        <?php // The mode only picks the endpoint and is never sent: Form.js reads it. ?>
                        <div class="modeOptions" id="donationModes">
                            <label class="modeOption">
                                <input type="radio" name="mode" value="monthly" checked
                                       data-action="/donor/updateDonationData" data-label="<?=$monthlyLabel?>">
                                <span><?=$this->t('Mesečno')?></span>
                            </label>
                            <label class="modeOption">
                                <input type="radio" name="mode" value="onetime"
                                       data-action="/donor/createInstruction" data-label="<?=$this->t('Doniraj jednokratno')?>">
                                <span><?=$this->t('Jednokratno')?></span>
                            </label>
                        </div>
                    </fieldset>
                    <label class="donationLabel" for="donationAmount"><?=$this->t('Iznos')?></label>
                    <div class="amountField">
                        <input type="number" name="amount" id="donationAmount" step="1" min="0" inputmode="numeric"
                               placeholder="<?=$this->t('Unesite iznos')?>" aria-describedby="donationMinimum">
                        <div class="currencySwitch" id="donationCurrencies" role="radiogroup" aria-label="<?=$this->t('Valuta')?>">
                            <label><input type="radio" name="currency" value="1" checked><span>RSD</span></label>
                            <label><input type="radio" name="currency" value="2"><span>EUR</span></label>
                        </div>
                    </div>
                    <p class="donationHint" id="donationMinimum" data-label="<?=$this->t('Najmanji iznos:')?>"><?=$this->t('Najmanji iznos:')?> 500 RSD</p>
                    <?php // Filled by Form.js: the suggestions depend on the currency. ?>
                    <div class="amountPresets" id="amountPresets"></div>
                    <?php // The icon lives outside the text node on purpose — Form.js swaps the
                          // copy with textContent, which would wipe an inline SVG sibling. ?>
                    <div class="donationInfo" id="donationModeInfo"
                         data-info-monthly="<?=$monthlyInfo?>"
                         data-info-onetime="<?=$oneTimeInfo?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2ZM12 4C7.58172 4 4 7.58172 4 12C4 16.4183 7.58172 20 12 20C16.4183 20 20 16.4183 20 12C20 7.58172 16.4183 4 12 4ZM12 11C12.5523 11 13 11.4477 13 12V15H13.5C14.0523 15 14.5 15.4477 14.5 16C14.5 16.5523 14.0523 17 13.5 17H10.5C9.94772 17 9.5 16.5523 9.5 16C9.5 15.4477 9.94772 15 10.5 15H11V13H10.5C9.94772 13 9.5 12.5523 9.5 12C9.5 11.4477 9.94772 11 10.5 11H12ZM11.75 7C12.4404 7 13 7.55964 13 8.25C13 8.94036 12.4404 9.5 11.75 9.5C11.0596 9.5 10.5 8.94036 10.5 8.25C10.5 7.55964 11.0596 7 11.75 7Z" fill="#262185"/>
                        </svg>
                        <span class="infoText"><?=$monthlyInfo?></span>
                    </div>
                </div>
                <div class="donationCard">
                    <fieldset>
                        <legend><?=$this->t('Način plaćanja')?></legend>
                        <p class="donationSubtitle"><?=$this->t('Izaberite jedan, više ili sve načine plaćanja')?></p>
                        <div class="methodOptions" id="donationMethods">
                            <label class="methodOption">
                                <input type="checkbox" name="methods[]" value="1">
                                <span class="methodName">RSD</span>
                                <span class="methodDescription"><?=$this->t('Dinarski bankovni  transfer')?></span>
                            </label>
                            <label class="methodOption">
                                <input type="checkbox" name="methods[]" value="2">
                                <span class="methodName">SEPA</span>
                                <span class="methodDescription"><?=$this->t('SEPA Međunarodni devizni transfer (samo za EU)')?></span>
                            </label>
                            <label class="methodOption">
                                <input type="checkbox" name="methods[]" value="3">
                                <span class="methodName">Western Union</span>
                                <span class="methodDescription"><?=$this->t('Western Union - Međunarodni devizni transfer (ceo svet)')?></span>
                            </label>
                            <label class="methodOption">
                                <input type="checkbox" name="methods[]" value="4">
                                <span class="methodName">MoneyGram</span>
                                <span class="methodDescription"><?=$this->t('MoneyGram - Međunarodni devizni transfer (ceo svet)')?></span>
                            </label>
                        </div>
                    </fieldset>
                </div>
            </div>
            <div id="donationFormActions">
                <?php // Label and target follow the selected mode; defaults to monthly, which is
                      // also the only option when no one-time donation is possible. ?>
                <button type="submit" class="buttonPrimary" disabled data-umami-event="donor_click_donate" title="<?=$monthlyLabel?>"><?=$monthlyLabel?></button>
            </div>
        </div>
    </form>
    <script type="application/json" id="donationExistingData"><?=json_encode([
        'projectId' => $block['existingProjectId'] ?? null,
        'paymentMethods' => $block['existingPaymentMethods'] ?? [],
        'amount' => $block['existingAmount'] ?? null,
        'currency' => $block['existingCurrency'] ?? null,
    ])?></script>
    <script type="module" src="<?=FRONT_ASSET_URL?>/js/donate.js?v=1.0.2"></script>
<?php endif; ?>
