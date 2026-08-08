<?php

namespace Sendportal\Base\Rules;

use Illuminate\Contracts\Validation\Rule;

class HasUnsubscribeLink implements Rule
{
    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     *
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        return static::contains($value);
    }

    /**
     * Whether the given content already carries an unsubscribe merge tag.
     *
     * Tolerates the whitespace variants the editor produces, e.g. {{ unsubscribe_url }}.
     */
    public static function contains(string $content): bool
    {
        return (bool)preg_match('/{{\s*unsubscribe_url\s*}}/i', $content);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return __('The content must contain an unsubscribe link. Add {{unsubscribe_url}} as the href of a link.');
    }
}
