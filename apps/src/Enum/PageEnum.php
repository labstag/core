<?php

namespace Labstag\Enum;

enum PageEnum: string
{
    case CHANGEPASSWORD = 'changepassword';
    case CV             = 'cv';
    case ERRORS         = 'error';
    case GAMES          = 'game';
    case HOME           = 'home';
    case LOGIN          = 'login';
    case LOSTPASSWORD   = 'lostpassword';
    case MOVIES         = 'movie';
    case PAGE           = 'page';
    case SORTIESEMAINE  = 'sortiesemaine';
    case PERSONS        = 'person';
    case POSTS          = 'post';
    case SAGA           = 'saga';
    case SERIES         = 'series';
    case STORIES        = 'story';
}
