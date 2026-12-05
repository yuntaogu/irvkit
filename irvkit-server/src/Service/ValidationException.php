<?php
namespace Nova\Service;

final class ValidationException extends \RuntimeException
{
    /** @var array<string,string> field => message */
    public array $fields;

    public function __construct(array $fields, string $message = 'Validation failed', int $code = 0)
    {
        $this->fields = $fields;
        parent::__construct($message, $code);
    }
}