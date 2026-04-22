<?php

namespace Pterodactyl\Http\Controllers\Api\Client\TicketPro;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketController extends ClientApiController
{
    /**
     * Get active departments.
     */
    public function getDepartments(Request $request): JsonResponse
    {
        $departments = DB::table('ticketpro_departments')
            ->where('enabled', true)
            ->orderBy('display_order')
            ->get(['id', 'name', 'description']);

        return response()->json(['departments' => $departments]);
    }

    /**
     * List user's tickets with pagination and filtering.
     */
    public function listTickets(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = DB::table('ticketpro_tickets')
            ->where('ticketpro_tickets.user_id', $user->id)
            ->join('ticketpro_departments', 'ticketpro_tickets.department_id', '=', 'ticketpro_departments.id')
            ->join('ticketpro_statuses', 'ticketpro_tickets.status_id', '=', 'ticketpro_statuses.id')
            ->select(
                'ticketpro_tickets.*',
                'ticketpro_departments.name as department_name',
                'ticketpro_statuses.name as status_name',
                'ticketpro_statuses.color as status_color',
                'ticketpro_statuses.is_closed_state'
            );

        // Filter by status
        if ($request->has('status_id') && $request->input('status_id')) {
            $query->where('ticketpro_tickets.status_id', $request->input('status_id'));
        }

        // Filter by priority
        if ($request->has('priority') && $request->input('priority')) {
            $query->where('ticketpro_tickets.priority', $request->input('priority'));
        }

        // Search by subject
        if ($request->has('search') && $request->input('search')) {
            $search = $request->input('search');
            $query->where('ticketpro_tickets.subject', 'LIKE', "%{$search}%");
        }

        $tickets = $query->orderBy('ticketpro_tickets.updated_at', 'desc')
            ->paginate(10);

        // Get stats
        $openCount = DB::table('ticketpro_tickets')
            ->where('user_id', $user->id)
            ->whereIn('status_id', DB::table('ticketpro_statuses')->where('is_closed_state', false)->pluck('id'))
            ->count();

        $totalCount = DB::table('ticketpro_tickets')
            ->where('user_id', $user->id)
            ->count();

        // Get statuses for filter
        $statuses = DB::table('ticketpro_statuses')->orderBy('display_order')->get(['id', 'name', 'color']);

        return response()->json([
            'tickets' => $tickets,
            'stats' => [
                'open' => $openCount,
                'total' => $totalCount,
            ],
            'statuses' => $statuses,
        ]);
    }

    /**
     * Create a new ticket.
     */
    public function createTicket(Request $request): JsonResponse
    {
        $user = $request->user();
        $settings = DB::table('ticketpro_settings')->first();

        if (!$settings || !$settings->enabled) {
            return response()->json(['error' => 'Ticket system is currently disabled.'], 403);
        }

        $validated = $request->validate([
            'department_id' => 'required|integer|exists:ticketpro_departments,id',
            'priority' => 'required|in:low,medium,high,critical',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'attachment_ids' => 'nullable|array',
            'attachment_ids.*' => 'integer',
        ]);

        // Verify department is enabled
        $department = DB::table('ticketpro_departments')
            ->where('id', $validated['department_id'])
            ->where('enabled', true)
            ->first();

        if (!$department) {
            return response()->json(['error' => 'Department not available.'], 422);
        }

        $defaultStatus = DB::table('ticketpro_statuses')->where('is_default', true)->first();
        if (!$defaultStatus) {
            $defaultStatus = DB::table('ticketpro_statuses')->first();
        }

        $ticketId = DB::table('ticketpro_tickets')->insertGetId([
            'user_id' => $user->id,
            'department_id' => $validated['department_id'],
            'status_id' => $defaultStatus->id,
            'priority' => $validated['priority'],
            'subject' => $validated['subject'],
            'created_by_admin' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $messageId = DB::table('ticketpro_messages')->insertGetId([
            'ticket_id' => $ticketId,
            'user_id' => $user->id,
            'is_admin_reply' => false,
            'message' => $validated['message'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Link attachments
        if (!empty($validated['attachment_ids'])) {
            DB::table('ticketpro_attachments')
                ->whereIn('id', $validated['attachment_ids'])
                ->whereNull('message_id')
                ->update(['message_id' => $messageId]);
        }

        // Discord Webhook notification
        if ($settings->notify_admin_new_ticket) {
            $this->sendDiscordWebhook(
                $settings,
                '🎫 New Ticket #' . $ticketId,
                'New ticket from **' . $user->username . '**',
                '5763719',
                [
                    ['name' => 'Subject', 'value' => $validated['subject'], 'inline' => true],
                    ['name' => 'Priority', 'value' => ucfirst($validated['priority']), 'inline' => true],
                    ['name' => 'Department', 'value' => $department->name, 'inline' => true],
                ]
            );
        }

        return response()->json([
            'success' => true,
            'ticket_id' => $ticketId,
            'message' => 'Ticket created successfully.',
        ]);
    }

    /**
     * Get ticket detail with messages.
     */
    public function getTicket(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $ticket = DB::table('ticketpro_tickets')
            ->join('ticketpro_departments', 'ticketpro_tickets.department_id', '=', 'ticketpro_departments.id')
            ->join('ticketpro_statuses', 'ticketpro_tickets.status_id', '=', 'ticketpro_statuses.id')
            ->where('ticketpro_tickets.id', $id)
            ->select(
                'ticketpro_tickets.*',
                'ticketpro_departments.name as department_name',
                'ticketpro_statuses.name as status_name',
                'ticketpro_statuses.color as status_color',
                'ticketpro_statuses.is_closed_state'
            )
            ->first();

        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        // Allow access if user owns the ticket or is admin
        if ($ticket->user_id !== $user->id && !$user->root_admin) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $messages = DB::table('ticketpro_messages')
            ->where('ticket_id', $id)
            ->join('users', 'ticketpro_messages.user_id', '=', 'users.id')
            ->select(
                'ticketpro_messages.*',
                'users.username'
            )
            ->orderBy('ticketpro_messages.created_at', 'asc')
            ->get();

        // Get attachments for each message
        $messageIds = $messages->pluck('id');
        $attachments = DB::table('ticketpro_attachments')
            ->whereIn('message_id', $messageIds)
            ->get();

        $messagesWithAttachments = $messages->map(function ($msg) use ($attachments) {
            $msg->attachments = $attachments->where('message_id', $msg->id)->values();
            return $msg;
        });

        // Mark admin messages as read
        DB::table('ticketpro_messages')
            ->where('ticket_id', $id)
            ->where('is_admin_reply', true)
            ->whereNull('read_at')
            ->where('user_id', '!=', $user->id)
            ->update(['read_at' => now()]);

        // Get settings for close permission
        $settings = DB::table('ticketpro_settings')->first();

        return response()->json([
            'ticket' => $ticket,
            'messages' => $messagesWithAttachments,
            'can_close' => $settings ? (bool) $settings->allow_user_close : false,
        ]);
    }

    /**
     * Reply to a ticket.
     */
    public function replyTicket(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $ticket = DB::table('ticketpro_tickets')->where('id', $id)->first();
        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        if ($ticket->user_id !== $user->id && !$user->root_admin) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        // Check if ticket is closed
        $status = DB::table('ticketpro_statuses')->where('id', $ticket->status_id)->first();
        if ($status && $status->is_closed_state) {
            return response()->json(['error' => 'Cannot reply to a closed ticket.'], 422);
        }

        $validated = $request->validate([
            'message' => 'required|string|max:5000',
            'attachment_ids' => 'nullable|array',
            'attachment_ids.*' => 'integer',
        ]);

        $messageId = DB::table('ticketpro_messages')->insertGetId([
            'ticket_id' => $id,
            'user_id' => $user->id,
            'is_admin_reply' => false,
            'message' => $validated['message'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Link attachments
        if (!empty($validated['attachment_ids'])) {
            DB::table('ticketpro_attachments')
                ->whereIn('id', $validated['attachment_ids'])
                ->whereNull('message_id')
                ->update(['message_id' => $messageId]);
        }

        // Set status to "Open" when user replies
        $openStatus = DB::table('ticketpro_statuses')
            ->where('is_default', true)
            ->first();

        if ($openStatus) {
            DB::table('ticketpro_tickets')->where('id', $id)->update([
                'status_id' => $openStatus->id,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('ticketpro_tickets')->where('id', $id)->update([
                'updated_at' => now(),
            ]);
        }

        // Discord Webhook notification
        $settings = DB::table('ticketpro_settings')->first();
        if ($settings && $settings->notify_admin_user_reply) {
            $this->sendDiscordWebhook(
                $settings,
                '💬 User Reply - Ticket #' . $id,
                Str::limit($validated['message'], 200),
                '15105570',
                [
                    ['name' => 'Subject', 'value' => $ticket->subject, 'inline' => true],
                    ['name' => 'User', 'value' => $user->username, 'inline' => true],
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message_id' => $messageId,
        ]);
    }

    /**
     * Close a ticket.
     */
    public function closeTicket(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $settings = DB::table('ticketpro_settings')->first();

        if (!$settings || !$settings->allow_user_close) {
            return response()->json(['error' => 'You are not allowed to close tickets.'], 403);
        }

        $ticket = DB::table('ticketpro_tickets')->where('id', $id)->first();
        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        if ($ticket->user_id !== $user->id) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $closedStatus = DB::table('ticketpro_statuses')
            ->where('is_closed_state', true)
            ->first();

        if (!$closedStatus) {
            return response()->json(['error' => 'No closed status configured.'], 500);
        }

        DB::table('ticketpro_tickets')->where('id', $id)->update([
            'status_id' => $closedStatus->id,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket closed.',
        ]);
    }

    /**
     * Upload an attachment.
     */
    public function uploadAttachment(Request $request): JsonResponse
    {
        $settings = DB::table('ticketpro_settings')->first();

        if (!$settings) {
            return response()->json(['error' => 'Settings not configured.'], 500);
        }

        $maxSize = $settings->max_attachment_size_mb * 1024; // KB for validation

        $request->validate([
            'file' => "required|file|max:{$maxSize}",
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();
        $size = $file->getSize();

        // Validate file type
        $allowedTypes = array_map('trim', explode(',', $settings->allowed_file_types));
        if (!in_array($extension, $allowedTypes)) {
            return response()->json([
                'error' => 'File type not allowed. Allowed: ' . $settings->allowed_file_types,
            ], 422);
        }

        // Store with UUID filename
        $uuid = Str::uuid()->toString();
        $storageName = $uuid . '.' . $extension;
        $file->storeAs('ticketpro/attachments', $storageName);

        $attachmentId = DB::table('ticketpro_attachments')->insertGetId([
            'message_id' => null,
            'filename' => $storageName,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size' => $size,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'attachment_id' => $attachmentId,
            'original_name' => $originalName,
            'size' => $size,
        ]);
    }

    /**
     * Download an attachment.
     */
    public function downloadAttachment(Request $request, int $id): BinaryFileResponse|JsonResponse
    {
        $user = $request->user();

        $attachment = DB::table('ticketpro_attachments')->where('id', $id)->first();
        if (!$attachment) {
            return response()->json(['error' => 'Attachment not found.'], 404);
        }

        // Verify access through ticket ownership
        if ($attachment->message_id) {
            $message = DB::table('ticketpro_messages')->where('id', $attachment->message_id)->first();
            if ($message) {
                $ticket = DB::table('ticketpro_tickets')->where('id', $message->ticket_id)->first();
                if ($ticket && $ticket->user_id !== $user->id && !$user->root_admin) {
                    return response()->json(['error' => 'Access denied.'], 403);
                }
            }
        }

        $path = storage_path('app/ticketpro/attachments/' . $attachment->filename);
        if (!file_exists($path)) {
            return response()->json(['error' => 'File not found on disk.'], 404);
        }

        return response()->download($path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
        ]);
    }

    /**
     * Get unread message count.
     */
    public function getUnreadCount(Request $request): JsonResponse
    {
        $user = $request->user();

        $count = DB::table('ticketpro_messages')
            ->join('ticketpro_tickets', 'ticketpro_messages.ticket_id', '=', 'ticketpro_tickets.id')
            ->where('ticketpro_tickets.user_id', $user->id)
            ->where('ticketpro_messages.is_admin_reply', true)
            ->whereNull('ticketpro_messages.read_at')
            ->count();

        return response()->json(['unread' => $count]);
    }

    /**
     * Send a Discord webhook notification.
     */
    private function sendDiscordWebhook($settings, string $title, string $description, string $color = '3447003', array $fields = []): void
    {
        if (!$settings || empty($settings->discord_webhook_url)) {
            return;
        }

        $embed = [
            'title' => $title,
            'description' => $description,
            'color' => (int) $color,
            'timestamp' => now()->toIso8601String(),
            'footer' => ['text' => 'TicketPro'],
        ];

        if (!empty($fields)) {
            $embed['fields'] = $fields;
        }

        try {
            Http::post($settings->discord_webhook_url, [
                'embeds' => [$embed],
            ]);
        } catch (\Exception $e) {
            // Silently fail - webhook errors should not break ticket operations
        }
    }
}
