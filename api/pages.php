<?php
require 'common.php';
require 'common_lists.php';
// Menu-ga sare: content waa inuu noqdaa fayl / Menu link must be a file name
if (($_POST['action'] ?? '') === 'save' && ($_POST['place'] ?? '') === 'nav'
    && !preg_match('/^[\w-]+\.(php|html)$/', trim($_POST['content'] ?? '')))
    reply(false, 'Menu content must be a file name, for example about.php', null, 422);
// Maamulka content-ka home page (admin) / Manage home page content
manage('pages', ['place' => ['logo','nav','header','badge','heading','card','sidebar','about','info','social','footer','about_head','contact_head'],
    'title' => 'text', 'content' => 'text']);
