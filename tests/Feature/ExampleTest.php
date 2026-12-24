<?php

declare(strict_types=1);

// Keep a test under this name: `laravel new` runs `pest --init`, which otherwise writes Pest's own here, and that one fails with no migrated database (psyao/kami#788).
it('schedules Kami\'s tasks from routes/console.php', function (): void {
    $this->artisan('schedule:list')->expectsOutputToContain('kami:sitemap')->assertSuccessful();
});
