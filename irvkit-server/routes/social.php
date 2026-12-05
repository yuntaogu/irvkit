<?php
declare(strict_types=1);

use Nova\Http\Controllers\{
    PostController, CommentController, LikeController,
    FollowController, ShareController, SearchController,
    MessageController, ConversationController, NotificationController, SystemMessageController
};

return function (\Nova\Http\Router $r) {
    $r->group('/api/v1', function($r) {
    });
};