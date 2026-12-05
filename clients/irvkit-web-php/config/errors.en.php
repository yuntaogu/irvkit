<?php
// config/errors.en.php
return [
    'codes' => [
        // Security / session / auth
        'CSRF_BAD'              => 'Security check failed. Please refresh the page and try again.',
        'UNAUTHORIZED'          => 'You need to sign in to continue.',
        'FORBIDDEN'             => 'You do not have permission to perform this action.',
        'ACCOUNT_DISABLED'      => 'Your account is disabled. Please contact support.',
        'ACCOUNT_DELETED'       => 'This account has been deleted.',
        'INVALID_CREDENTIALS'   => 'Incorrect email or password.',
        'TOKEN_MISSING'         => 'Authentication token is missing.',
        'TOKEN_INVALID'         => 'Invalid authentication token.',
        'TOKEN_EXPIRED'         => 'Your session has expired. Please sign in again.',
        'REFRESH_EXPIRED'       => 'Your session has expired. Please sign in again.',
        'BAD_SIGNATURE'         => 'Request signature is invalid.',
        'RATE_LIMIT'            => 'Too many requests. Please slow down and try again later.',

        // Validation / inputs
        'VALIDATION'            => 'There are errors in your submission. Please fix them and try again.',
        'EMAIL_REQUIRED'        => 'Email is required.',
        'PASSWORD_REQUIRED'     => 'Password is required.',
        'HANDLE_REQUIRED'       => 'Username is required.',
        'EMAIL_INVALID'         => 'Please enter a valid email address.',
        'PASSWORD_WEAK'         => 'Your password is too weak. Use more characters with a mix of letters, numbers and symbols.',
        'PASSWORD_REUSED'       => 'New password must be different from recent passwords.',
        'HANDLE_INVALID'        => 'Username contains invalid characters.',
        'HANDLE_LENGTH'         => 'Username length is out of range.',
        'PAYLOAD_TOO_LARGE'     => 'Submitted data is too large.',
        'UNSUPPORTED_MEDIA'     => 'Unsupported content type.',
        'MISSING_FIELDS'        => 'Some required fields are missing.',

        // Uniqueness / conflicts
        'EMAIL_TAKEN'           => 'This email is already registered.',
        'HANDLE_TAKEN'          => 'This username is already taken.',
        'ALREADY_EXISTS'        => 'The resource already exists.',
        'CONFLICT_STATE'        => 'The resource is in a conflicting state. Please refresh and try again.',

        // Resource / routing
        'NOT_FOUND'             => 'The requested resource was not found.',
        'ROUTE_NOT_FOUND'       => 'The requested page does not exist.',
        'METHOD_NOT_ALLOWED'    => 'This method is not allowed for the requested resource.',

        // Files / uploads / images
        'FILE_REQUIRED'         => 'Please select a file to upload.',
        'FILE_TOO_LARGE'        => 'File is too large.',
        'FILE_TYPE_INVALID'     => 'Unsupported file format.',
        'IMAGE_DIMENSIONS'      => 'Image dimensions are not supported.',
        'AVATAR_TOO_LARGE'      => 'Avatar file is too large.',
        'AVATAR_FORMAT'         => 'Unsupported avatar format.',

        // Social domain examples
        'POST_TOO_LONG'         => 'Post content is too long.',
        'COMMENT_TOO_LONG'      => 'Comment is too long.',
        'LIKE_DUPLICATE'        => 'You have already liked this post.',
        'FOLLOW_SELF'           => 'You cannot follow yourself.',
        'FOLLOW_DUPLICATE'      => 'You are already following this user.',
        'UNFOLLOW_NOT_FOUND'    => 'You are not following this user.',
        'MESSAGE_EMPTY'         => 'Message cannot be empty.',
        'THREAD_CLOSED'         => 'This thread is closed to new replies.',
        'QUOTA_EXCEEDED'        => 'You have reached your usage quota.',

        // Payments / subscriptions (if used later)
        'BILLING_REQUIRED'      => 'A valid payment method is required.',
        'SUBSCRIPTION_REQUIRED' => 'An active subscription is required to access this feature.',
        'SUBSCRIPTION_EXPIRED'  => 'Your subscription has expired.',

        // Backend / infra
        'UPSTREAM_ERROR'        => 'The service is temporarily unavailable. Please try again later.',
        'DB_ERROR'              => 'A database error occurred.',
        'CACHE_ERROR'           => 'A cache error occurred.',
        'SERVICE_UNAVAILABLE'   => 'Service is temporarily unavailable. Please try again later.',
        'TIMEOUT'               => 'Request timed out. Please try again.',
        'INTERNAL_ERROR'        => 'An internal error occurred. Please try again later.',
    ],

    'http' => [
        // 2xx rarely mapped; included for completeness
        200 => 'OK.',
        201 => 'Created successfully.',
        204 => 'No content.',

        // 4xx client errors
        400 => 'Bad request. Please check your input and try again.',
        401 => 'Unauthorized. Please sign in.',
        402 => 'Payment required.',
        403 => 'Forbidden. You do not have permission to access this resource.',
        404 => 'Not found.',
        405 => 'Method not allowed.',
        406 => 'Not acceptable.',
        408 => 'Request timeout. Please try again.',
        409 => 'That email or username is already in use. Please try another one.',
        410 => 'Gone. The resource is no longer available.',
        411 => 'Length required.',
        412 => 'Precondition failed.',
        413 => 'Payload too large.',
        414 => 'URI too long.',
        415 => 'Unsupported media type.',
        416 => 'Range not satisfiable.',
        417 => 'Expectation failed.',
        418 => 'I’m a teapot.',
        419 => 'Page expired. Please refresh and try again.',
        421 => 'Misdirected request.',
        422 => 'Unprocessable entity. Please fix validation errors and try again.',
        423 => 'Locked.',
        424 => 'Failed dependency.',
        425 => 'Too early.',
        426 => 'Upgrade required.',
        428 => 'Precondition required.',
        429 => 'Too many requests. Please slow down.',
        431 => 'Request header fields too large.',
        451 => 'Unavailable for legal reasons.',

        // 5xx server errors
        500 => 'Internal server error. Please try again later.',
        501 => 'Not implemented.',
        502 => 'Bad gateway.',
        503 => 'Service unavailable. Please try again later.',
        504 => 'Gateway timeout.',
        505 => 'HTTP version not supported.',
        506 => 'Variant also negotiates.',
        507 => 'Insufficient storage.',
        508 => 'Loop detected.',
        510 => 'Not extended.',
        511 => 'Network authentication required.',
    ],
];