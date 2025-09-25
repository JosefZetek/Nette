<?php

declare(strict_types=1);

namespace App\Presentation\About;

use App\Presentation\BasePresenter\BasePresenter;

final class AboutPresenter extends BasePresenter
{
    public function renderDefault(): void
    {
        $this->template->setTranslator($this->translator);
        $this->template->currencyManager = $this->currencyManager;
        $this->template->databaseConnection = $this->databaseConnection;
    }
}
