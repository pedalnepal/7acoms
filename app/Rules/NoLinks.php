<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rejects links and HTML in free-text fields. Spammers put URLs in the name
 * field so that the confirmation email this site sends ("Dear <name>") carries
 * their link to whatever address they typed in.
 */
class NoLinks implements ValidationRule
{
    private const PATTERN = '~
          [a-z][a-z0-9+.\-]*://          # http://, https://, ftp:// ...
        | \bwww\.                        # www.example
        | <\s*/?\s*[a-z!]                # HTML tags
        | \[/?(?:url|link|img)\b         # BBCode
        | \b[a-z0-9\-]{2,}\.(?:com|net|org|info|biz|ru|cn|xyz|io|online|site|club|shop|store|link|click|ly|gl|tk|pw|cc|ws|su|icu|bid|loan)\b
        | t\.me/                         # Telegram
    ~xi';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::PATTERN, $value)) {
            $fail('The :attribute may not contain links or web addresses.');
        }
    }
}
