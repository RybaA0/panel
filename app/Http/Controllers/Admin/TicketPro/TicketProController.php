<?php

namespace Pterodactyl\Http\Controllers\Admin\TicketPro;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pterodactyl\Models\User;
use Pterodactyl\Http\Controllers\Controller;

class TicketProController extends Controller
{
    public function index(): View
    {
        $settings = DB::table('ticketpro_settings')->first();
        $departments = DB::table('ticketpro_departments')->orderBy('display_order')->get();
        $statuses = DB::table('ticketpro_statuses')->orderBy('display_order')->get();

        $openStatusIds = DB::table('ticketpro_statuses')
            ->where('is_closed_state', false)
            ->pluck('id');
        $closedStatusIds = DB::table('ticketpro_statuses')
            ->where('is_closed_state', true)
            ->pluck('id');

        $stats = [
            'total' => DB::table('ticketpro_tickets')->count(),
            'open' => DB::table('ticketpro_tickets')->whereIn('status_id', $openStatusIds)->count(),
            'closed' => DB::table('ticketpro_tickets')->whereIn('status_id', $closedStatusIds)->count(),
        ];

        $tickets = DB::table('ticketpro_tickets')
            ->join('users', 'ticketpro_tickets.user_id', '=', 'users.id')
            ->join('ticketpro_departments', 'ticketpro_tickets.department_id', '=', 'ticketpro_departments.id')
            ->join('ticketpro_statuses', 'ticketpro_tickets.status_id', '=', 'ticketpro_statuses.id')
            ->select(
                'ticketpro_tickets.*',
                'users.username',
                'users.email',
                'ticketpro_departments.name as department_name',
                'ticketpro_statuses.name as status_name',
                'ticketpro_statuses.color as status_color',
                'ticketpro_statuses.is_closed_state'
            )
            ->orderBy('ticketpro_tickets.updated_at', 'desc')
            ->get();

        return view('admin.ticketpro.index', [
            'settings' => $settings,
            'departments' => $departments,
            'statuses' => $statuses,
            'tickets' => $tickets,
            'stats' => $stats,
        ]);
    }

    /**
     * Handle POST requests from forms (dispatch based on action field).
     */
    public function handlePost(Request $request): RedirectResponse|JsonResponse
    {
        $action = $request->input('action');

        return match ($action) {
            'save_settings' => $this->saveSettings($request),
            'save_department' => $this->saveDepartment($request),
            'delete_department' => $this->deleteDepartment($request),
            'save_status' => $this->saveStatus($request),
            'delete_status' => $this->deleteStatus($request),
            'change_status' => $this->changeStatus($request),
            'create_ticket' => $this->createTicket($request),
            'search_users' => $this->searchUsers($request),
            'upload_attachment' => $this->uploadAttachment($request),
            'reply_ticket' => $this->replyTicket($request),
            default => redirect()->route('admin.ticketpro')->with('error', 'Unknown action.'),
        };
    }

    /**
     * Get ticket detail with messages (AJAX).
     */
    public function getTicket(Request $request, int $id): JsonResponse
    {
        $ticket = DB::table('ticketpro_tickets')
            ->join('users', 'ticketpro_tickets.user_id', '=', 'users.id')
            ->join('ticketpro_departments', 'ticketpro_tickets.department_id', '=', 'ticketpro_departments.id')
            ->join('ticketpro_statuses', 'ticketpro_tickets.status_id', '=', 'ticketpro_statuses.id')
            ->where('ticketpro_tickets.id', $id)
            ->select(
                'ticketpro_tickets.*',
                'users.username',
                'users.email',
                'ticketpro_departments.name as department_name',
                'ticketpro_statuses.name as status_name',
                'ticketpro_statuses.color as status_color',
                'ticketpro_statuses.is_closed_state'
            )
            ->first();

        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        $messages = DB::table('ticketpro_messages')
            ->where('ticket_id', $id)
            ->join('users', 'ticketpro_messages.user_id', '=', 'users.id')
            ->select('ticketpro_messages.*', 'users.username')
            ->orderBy('ticketpro_messages.created_at', 'asc')
            ->get();

        $messageIds = $messages->pluck('id');
        $attachments = DB::table('ticketpro_attachments')
            ->whereIn('message_id', $messageIds)
            ->get();

        $messagesWithAttachments = $messages->map(function ($msg) use ($attachments) {
            $msg->attachments = $attachments->where('message_id', $msg->id)->values();
            return $msg;
        });

        $statuses = DB::table('ticketpro_statuses')->orderBy('display_order')->get();

        return response()->json([
            'ticket' => $ticket,
            'messages' => $messagesWithAttachments,
            'statuses' => $statuses,
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        DB::table('ticketpro_settings')->update([
            'enabled' => $request->has('enabled') ? 1 : 0,
            'max_attachments_per_message' => (int) $request->input('max_attachments_per_message', 3),
            'max_attachment_size_mb' => (int) $request->input('max_attachment_size_mb', 10),
            'allowed_file_types' => $request->input('allowed_file_types', 'jpg,jpeg,png,gif,pdf,txt,log,zip'),
            'allow_user_close' => $request->has('allow_user_close') ? 1 : 0,
            'notify_admin_new_ticket' => $request->has('notify_admin_new_ticket') ? 1 : 0,
            'notify_admin_user_reply' => $request->has('notify_admin_user_reply') ? 1 : 0,
            'notify_user_admin_reply' => $request->has('notify_user_admin_reply') ? 1 : 0,
            'notify_user_status_change' => $request->has('notify_user_status_change') ? 1 : 0,
            'discord_webhook_url' => $request->input('discord_webhook_url') ?: null,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.ticketpro')->with('success', 'Settings saved successfully!');
    }

    public function saveDepartment(Request $request): RedirectResponse
    {
        $id = $request->input('department_id');
        $data = [
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'enabled' => $request->has('dept_enabled') ? 1 : 0,
            'display_order' => (int) $request->input('display_order', 0),
            'updated_at' => now(),
        ];

        if ($id) {
            DB::table('ticketpro_departments')->where('id', $id)->update($data);
        } else {
            $data['created_at'] = now();
            DB::table('ticketpro_departments')->insert($data);
        }

        return redirect()->route('admin.ticketpro')->with('success', 'Department saved!');
    }

    public function deleteDepartment(Request $request): RedirectResponse
    {
        $id = $request->input('department_id');
        $ticketCount = DB::table('ticketpro_tickets')->where('department_id', $id)->count();

        if ($ticketCount > 0) {
            return redirect()->route('admin.ticketpro')->with('error', "Cannot delete department: $ticketCount ticket(s) still assigned.");
        }

        DB::table('ticketpro_departments')->where('id', $id)->delete();
        return redirect()->route('admin.ticketpro')->with('success', 'Department deleted!');
    }

    public function saveStatus(Request $request): RedirectResponse
    {
        $id = $request->input('status_id');
        $isDefault = $request->has('is_default') ? 1 : 0;

        $data = [
            'name' => $request->input('name'),
            'color' => $request->input('color', '#6b7280'),
            'is_default' => $isDefault,
            'is_closed_state' => $request->has('is_closed_state') ? 1 : 0,
            'display_order' => (int) $request->input('display_order', 0),
            'updated_at' => now(),
        ];

        if ($isDefault) {
            DB::table('ticketpro_statuses')->update(['is_default' => 0]);
        }

        if ($id) {
            DB::table('ticketpro_statuses')->where('id', $id)->update($data);
        } else {
            $data['created_at'] = now();
            DB::table('ticketpro_statuses')->insert($data);
        }

        return redirect()->route('admin.ticketpro')->with('success', 'Status saved!');
    }

    public function deleteStatus(Request $request): RedirectResponse
    {
        $id = $request->input('status_id');

        $status = DB::table('ticketpro_statuses')->where('id', $id)->first();
        if (!$status) {
            return redirect()->route('admin.ticketpro')->with('error', 'Status not found.');
        }

        if ($status->is_default || $status->is_closed_state) {
            return redirect()->route('admin.ticketpro')->with('error', 'System status cannot be deleted.');
        }

        $ticketCount = DB::table('ticketpro_tickets')->where('status_id', $id)->count();
        if ($ticketCount > 0) {
            return redirect()->route('admin.ticketpro')->with('error', "Cannot delete status: $ticketCount ticket(s) still assigned.");
        }

        DB::table('ticketpro_statuses')->where('id', $id)->delete();
        return redirect()->route('admin.ticketpro')->with('success', 'Status deleted!');
    }

    public function replyTicket(Request $request): JsonResponse
    {
        $ticketId = $request->input('ticket_id');
        $message = $request->input('message');
        $attachmentIds = $request->input('attachment_ids', []);
        $user = $request->user();

        if (!$message) {
            return response()->json(['error' => 'Message cannot be empty.'], 422);
        }

        $ticket = DB::table('ticketpro_tickets')->where('id', $ticketId)->first();
        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        $messageId = DB::table('ticketpro_messages')->insertGetId([
            'ticket_id' => $ticketId,
            'user_id' => $user->id,
            'is_admin_reply' => true,
            'message' => $message,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!empty($attachmentIds) && is_array($attachmentIds)) {
            DB::table('ticketpro_attachments')
                ->whereIn('id', $attachmentIds)
                ->whereNull('message_id')
                ->update(['message_id' => $messageId]);
        }

        $answeredStatus = DB::table('ticketpro_statuses')
            ->where('name', 'Answered')
            ->orWhere('name', 'Beantwortet')
            ->first();

        if ($answeredStatus) {
            DB::table('ticketpro_tickets')->where('id', $ticketId)->update([
                'status_id' => $answeredStatus->id,
                'updated_at' => now(),
            ]);
        }

        $this->sendDiscordWebhook(
            '💬 Admin Reply - Ticket #' . $ticketId,
            Str::limit($message, 200),
            '3447003',
            [
                ['name' => 'Subject', 'value' => $ticket->subject, 'inline' => true],
                ['name' => 'Admin', 'value' => $user->username, 'inline' => true],
            ]
        );

        return response()->json(['success' => true, 'message_id' => $messageId]);
    }

    public function changeStatus(Request $request): RedirectResponse
    {
        $ticketId = $request->input('ticket_id');
        $statusId = $request->input('status_id');

        $status = DB::table('ticketpro_statuses')->where('id', $statusId)->first();
        if (!$status) {
            return redirect()->route('admin.ticketpro')->with('error', 'Status not found.');
        }

        DB::table('ticketpro_tickets')->where('id', $ticketId)->update([
            'status_id' => $statusId,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.ticketpro')->with('success', 'Status changed!');
    }

    public function createTicket(Request $request): RedirectResponse
    {
        $userId = $request->input('user_id');
        $departmentId = $request->input('department_id');
        $priority = $request->input('priority', 'medium');
        $subject = $request->input('subject');
        $message = $request->input('message');
        $admin = $request->user();

        if (!$userId || !$departmentId || !$subject || !$message) {
            return redirect()->route('admin.ticketpro')->with('error', 'All fields are required.');
        }

        $user = User::find($userId);
        if (!$user) {
            return redirect()->route('admin.ticketpro')->with('error', 'User not found.');
        }

        $defaultStatus = DB::table('ticketpro_statuses')->where('is_default', true)->first();

        $ticketId = DB::table('ticketpro_tickets')->insertGetId([
            'user_id' => $userId,
            'department_id' => $departmentId,
            'status_id' => $defaultStatus->id,
            'priority' => $priority,
            'subject' => $subject,
            'created_by_admin' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ticketpro_messages')->insert([
            'ticket_id' => $ticketId,
            'user_id' => $admin->id,
            'is_admin_reply' => true,
            'message' => $message,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.ticketpro')->with('success', "Ticket created for {$user->username}!");
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $query = $request->input('query', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $users = User::where('username', 'LIKE', "%{$query}%")
            ->orWhere('email', 'LIKE', "%{$query}%")
            ->limit(10)
            ->get(['id', 'username', 'email']);

        return response()->json($users);
    }

    public function uploadAttachment(Request $request): JsonResponse
    {
        $settings = DB::table('ticketpro_settings')->first();
        $maxSize = $settings->max_attachment_size_mb * 1024;

        $request->validate(['file' => "required|file|max:{$maxSize}"]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        $allowedTypes = array_map('trim', explode(',', $settings->allowed_file_types));
        if (!in_array($extension, $allowedTypes)) {
            return response()->json(['error' => 'File type not allowed.'], 422);
        }

        $uuid = Str::uuid()->toString();
        $storageName = $uuid . '.' . $extension;
        $file->storeAs('ticketpro/attachments', $storageName);

        $attachmentId = DB::table('ticketpro_attachments')->insertGetId([
            'message_id' => null,
            'filename' => $storageName,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'attachment_id' => $attachmentId,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ]);
    }

    private function sendDiscordWebhook(string $title, string $description, string $color = '3447003', array $fields = []): void
    {
        $settings = DB::table('ticketpro_settings')->first();
        if (!$settings || empty($settings->discord_webhook_url)) {
            return;
        }

        try {
            Http::post($settings->discord_webhook_url, [
                'embeds' => [[
                    'title' => $title,
                    'description' => $description,
                    'color' => (int) $color,
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => 'TicketPro'],
                    'fields' => $fields,
                ]],
            ]);
        } catch (\Exception $e) {
            // Silently fail
        }
    }
}
