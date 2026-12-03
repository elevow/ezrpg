<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Title: Random Functions
  This file contains functions that deal with generating random values.
*/

/*
  Function: createKey
  Generates a random sequence of characters.

  Parameters:
  $length - Length of key to generate.
  $option - Change the character set.

  Returns:
  The generated key.

  Example Usage:
  > $new_key = createKey(1024);
*/
function createKey($length, $option=0) {
    if ($option == 1)
    {
        $chars = "cefhklmnrtuvwxyCEFHKLMNRTUVWXY349";
    }
    else
    {
        $chars = "abcdefghijkmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|:><,./?`~";
    }
	
    //random_int() uses the operating system's secure random source, so keys can't be predicted
    $max = strlen($chars) - 1;
    $pass = '';
    for ($i = 0; $i < $length; $i++)
        $pass .= $chars[random_int(0, $max)];

    return $pass;
}

function randColor()
{
    $rand1 = mt_rand(0, 1);
    if ($rand1 == 1)
    {
        return mt_rand(0, 70);
    }
    else
    {
        return mt_rand(180, 255);
    }
}
?>