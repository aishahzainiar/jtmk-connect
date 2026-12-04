<?php

namespace App\Support;

class Sql
{
    /**
     * A LIKE pattern that treats % and _ typed by a user as ordinary characters.
     */
    public static function contains(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }
}
