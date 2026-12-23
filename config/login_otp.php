<?php

declare(strict_types=1);

/*
 * A standing sign-in code for named test accounts, for use while no SMTP
 * account is configured and a mailed code cannot arrive.
 *
 * The allowlist is the whole safety property. An address that is not on it
 * gets a CSPRNG code exactly as before, so a leaked test code opens the test
 * accounts and nothing else. An empty list — the default — turns the feature
 * off entirely, which is what production should run once mail is configured.
 */
return [

    /*
     * Comma-separated addresses that may sign in with the fixed code below.
     * Keep real customer and seller addresses off this list: it opens the
     * seller login too.
     */
    'test_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('LOGIN_OTP_TEST_EMAILS', '')),
    ))),

    'test_code' => (string) env('LOGIN_OTP_TEST_CODE', '123456'),

];
