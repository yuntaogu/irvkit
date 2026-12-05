<?php
declare(strict_types=1);

// Synthetic showcase content only. No data is copied from the maintainer's database.
return static function (PDO $pdo): void {
    $authors = [
        ['irvkit_studio', 'Irvkit Studio', 'Notes on building with a shared app foundation.'],
        ['alex_demo', 'Alex Morgan', 'Exploring thoughtful web and native experiences.'],
        ['sam_demo', 'Sam Taylor', 'Small products, clear interfaces, useful conversations.'],
    ];
    $users = [];
    $insertUser = $pdo->prepare('INSERT INTO users (handle,email,password_hash,display_name,bio,status,is_admin) VALUES (?,?,?,?,?,1,0)');
    foreach ($authors as [$handle, $name, $bio]) {
        // Demo authors have random, undisclosed passwords; no shared login is published.
        $insertUser->execute([$handle, $handle.'@demo.invalid', password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $name, $bio]);
        $users[] = (int)$pdo->lastInsertId();
    }
    $posts = [
        [0, 'Welcome to Irvkit. This community is a place to share ideas, ask questions, and explore a shared foundation for web and native apps.'],
        [1, 'A clear API contract makes collaboration easier. Agree on request fields, response shapes, and error messages before building the next screen.'],
        [2, 'What makes a community feed easier to read? I prefer short paragraphs, clear author details, and enough space between conversations.'],
        [0, 'One backend, two experiences. The PHP API connects the browser client and native iOS app to the same accounts and profile data.'],
        [1, 'Testing on a real phone reveals the details: touch targets, keyboard behavior, and what happens when the network changes.'],
        [2, 'What are you building next? Share your idea, who it is for, and the first feature you want to bring to life.'],
    ];
    $insertPost = $pdo->prepare('INSERT INTO social_posts (user_id,content,created_at) VALUES (?,?,DATE_SUB(NOW(), INTERVAL ? HOUR))');
    $ids = [];
    foreach ($posts as $i => [$author, $content]) {
        $insertPost->execute([$users[$author], $content, count($posts)-$i]);
        $ids[] = (int)$pdo->lastInsertId();
    }
    $insertComment = $pdo->prepare('INSERT INTO social_comments (post_id,user_id,content) VALUES (?,?,?)');
    foreach ([[2,1,'Readable text and a focused first sentence make a big difference on a phone.'],[4,2,'I always check the submit button with the on-screen keyboard open.'],[5,0,'A small member community is a great place to start. Which audience do you have in mind?']] as [$post,$author,$text]) {
        $insertComment->execute([$ids[$post],$users[$author],$text]);
        $pdo->prepare('UPDATE social_posts SET replies_count=replies_count+1 WHERE id=?')->execute([$ids[$post]]);
    }
};
