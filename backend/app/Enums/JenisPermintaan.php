<?php

namespace App\Enums;

enum JenisPermintaan: string
{
    case AplikasiBaru = 'aplikasi_baru';
    case PengembanganFitur = 'pengembangan_fitur';
    case PerbaikanBug = 'perbaikan_bug';
}
