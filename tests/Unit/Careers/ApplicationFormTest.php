<?php

declare(strict_types=1);

namespace App\Tests\Unit\Careers;

use App\Careers\ApplicationForm;
use App\Http\Request;
use App\Support\Lang;
use PHPUnit\Framework\TestCase;

final class ApplicationFormTest extends TestCase
{
    public function testSubmittedValuesAreCleaned(): void
    {
        $v = ApplicationForm::submitted(new Request('POST', '/carrieres/dev', [], [
            'civility' => 'Dr', 'last_name' => " Martin\n", 'first_name' => 'Jeanne', 'phone' => '06 12 34 56 78',
            'email' => 'Jeanne@Example.TEST', 'message' => "Bonjour\r\nVoici mon CV.\x07",
        ]));

        self::assertSame('', $v['civility'], 'civilité inconnue ignorée');
        self::assertSame('Martin', $v['last_name']);
        self::assertSame('jeanne@example.test', $v['email']);
        self::assertSame("Bonjour\nVoici mon CV.", $v['message']);
        self::assertSame([], ApplicationForm::validate($v, true, ApplicationForm::messages(Lang::from('fr'))));
    }

    public function testErrorsFollowTheFormOrderAndThePageLanguage(): void
    {
        $messages = ApplicationForm::messages(Lang::from('en'));
        $errors = ApplicationForm::validate(ApplicationForm::EMPTY, false, $messages);

        self::assertSame(['last_name', 'first_name', 'phone', 'email', 'consent'], array_keys($errors));
        self::assertSame('Please enter your last name.', $errors['last_name']);
        self::assertSame('Veuillez indiquer votre prénom.', ApplicationForm::messages(Lang::from('fr'))['first_name']);
    }
}
