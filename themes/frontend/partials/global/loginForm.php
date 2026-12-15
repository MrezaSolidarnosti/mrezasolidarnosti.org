<?php
/*
 * The donor login form. Shared by the two layouts in the app/login block: the standard
 * page and the single-card Barič variant. The class names are load-bearing - login.js
 * binds to .loginActionContainer, and components/_form.scss styles everything inside it.
 */
?>
<form class="loginActionContainer" action="/donor/login" method="post">
    <div class="messagesContainer">

    </div>
    <label>Email<span>*</span></label>
    <div class="loginInputContainer">
        <div class="loginMailSvg">
            <svg width="18" height="12" viewBox="0 0 18 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M17.5 10.5001C17.5 10.7653 17.3945 11.0197 17.207 11.2072C17.0195 11.3946 16.7652 11.5001 16.5 11.5001H1.5C1.23482 11.5001 0.980497 11.3946 0.792969 11.2072C0.60547 11.0197 0.500042 10.7653 0.5 10.5001V2.37512L7.18457 9.03918L7.1875 9.04114C7.6706 9.51586 8.31982 9.78246 8.99707 9.7843V9.78528L8.99805 9.7843L8.99902 9.78528V9.7843C9.33491 9.78575 9.66798 9.72095 9.97852 9.5929C10.2894 9.46465 10.5712 9.27544 10.8086 9.03723L17.5 2.3468V10.5001Z" fill="#262185" stroke="#262185"/>
                <path d="M8.33196 7.91999C8.50973 8.09271 8.74784 8.18934 8.9957 8.18934C9.24357 8.18934 9.48168 8.09271 9.65945 7.91999L16.9269 0.652499C16.9759 0.603306 17.0102 0.541509 17.026 0.473981C17.0419 0.406453 17.0388 0.335842 17.0169 0.27C16.9344 8.94068e-08 16.7019 0 16.4994 0H1.49947C1.28947 0 1.06447 8.94068e-08 0.98197 0.27C0.960124 0.335842 0.95697 0.406453 0.972859 0.473981C0.988748 0.541509 1.02306 0.603306 1.07197 0.652499L8.33196 7.91999Z" fill="#262185"/>
            </svg>
        </div>
        <input name="email" aria-label="email" type="email" placeholder="<?=htmlentities($placeholder ?? 'email@example.com')?>">
    </div>
    <?php if(!empty($block['buttonText'])): ?>
        <button type="submit" title="<?=htmlentities($block['buttonText'])?>" class="buttonPrimary centered">
            <?=$block['buttonSvg'] ?? ''?>
            <?=htmlentities($block['buttonText'])?>
        </button>
    <?php endif; ?>
    <?=$block['footerText'] ?? ''?>
</form>
