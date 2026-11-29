<?php

namespace App\Modules\Advisor\Services\Ai;

use RuntimeException;

/** Kegagalan panggilan ai-service; pesannya menjadi fallback_reason (internal HttpAIAdapter). */
final class AiFailure extends RuntimeException {}
