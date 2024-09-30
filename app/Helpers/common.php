<?php

function getGravatarUrl($username) {
    $hash = md5(strtolower(trim($username)));
    return "https://www.gravatar.com/avatar/$hash?s=200&d=identicon";
}
