<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/permission.php', [
    'no-permission' => 'Du hast keine Berechtigung um auf diese Seite zuzugreifen.',
    'delete_frage' => 'Willst du wirklich dieses Recht löschen?',
]);
