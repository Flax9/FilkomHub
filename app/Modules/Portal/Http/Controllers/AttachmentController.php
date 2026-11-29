<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\TicketAttachment;
use App\Modules\Portal\Services\AnnouncementService;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function downloadAnnouncement(
        Request $request,
        Announcement $announcement,
        AnnouncementService $announcements,
    ): StreamedResponse {
        abort_unless($announcements->canView($request->user(), $announcement), 403);

        abort_if(
            $announcement->attachment_path === null
            || ! Storage::disk('local')->exists($announcement->attachment_path),
            404,
        );

        return Storage::disk('local')->download(
            $announcement->attachment_path,
            $announcement->attachment_name ?: basename($announcement->attachment_path),
        );
    }

    public function downloadTicketAttachment(
        Request $request,
        TicketAttachment $attachment,
        TicketService $tickets,
    ): StreamedResponse {
        $attachment->loadMissing('ticket');
        abort_if($attachment->ticket === null, 404);
        abort_unless($tickets->canView($request->user(), $attachment->ticket), 403);

        abort_if(! Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name,
        );
    }
}
