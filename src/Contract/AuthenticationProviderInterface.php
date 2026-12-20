<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface AuthenticationProviderInterface
{
    public function authorizationHeader(): string;
}
