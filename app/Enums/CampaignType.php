<?php

namespace App\Enums;

enum CampaignType: string
{
    case Birthday = 'cumpleanos';
    case Reactivation = 'reactivacion';
    case PostVisitNps = 'post_visita_nps';
}
