<?php

namespace common\components;

enum Table: string {
    case Familia = 'familia';
    case Orcamento = 'orcamento';
    case Rendimento = 'rendimento';
    case Bolsa = 'bolsa';
    case Despesa = 'despesa';
    case Codigo = 'codigo';
    case Convite = 'convite';
    case User = 'user';
}