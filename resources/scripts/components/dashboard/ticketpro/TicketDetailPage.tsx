import React, { useEffect, useState, useCallback } from 'react';
import { useHistory, useLocation } from 'react-router-dom';
import http from '@/api/http';
import PageContentBlock from '@/components/elements/PageContentBlock';
import Spinner from '@/components/elements/Spinner';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faArrowLeft,
    faPaperPlane,
    faUpload,
    faTimes,
    faFile,
    faDownload,
    faLock,
    faExclamationCircle,
    faUser,
    faUserShield,
} from '@fortawesome/free-solid-svg-icons';

interface Attachment {
    id: number;
    original_name: string;
    size: number;
    mime_type: string;
}

interface Message {
    id: number;
    user_id: number;
    username: string;
    is_admin_reply: boolean;
    message: string;
    attachments: Attachment[];
    created_at: string;
    read_at: string | null;
}

interface Ticket {
    id: number;
    subject: string;
    priority: string;
    department_name: string;
    status_name: string;
    status_color: string;
    is_closed_state: boolean;
    created_at: string;
    updated_at: string;
}

interface TicketDetailData {
    ticket: Ticket;
    messages: Message[];
    can_close: boolean;
}

interface UploadedFile {
    id: number;
    original_name: string;
    size: number;
}

const priorityLabels: Record<string, string> = {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
    critical: 'Critical',
};

const priorityColors: Record<string, string> = {
    low: 'bg-gray-500',
    medium: 'bg-blue-500',
    high: 'bg-yellow-500',
    critical: 'bg-red-500',
};

export default () => {
    const history = useHistory();
    const location = useLocation();
    const id = new URLSearchParams(location.search).get('id');
    const [data, setData] = useState<TicketDetailData | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    const [replyMessage, setReplyMessage] = useState('');
    const [replying, setReplying] = useState(false);
    const [closing, setClosing] = useState(false);
    const [confirmClose, setConfirmClose] = useState(false);
    const [attachments, setAttachments] = useState<UploadedFile[]>([]);
    const [uploading, setUploading] = useState(false);
    const [dragOver, setDragOver] = useState(false);

    const fetchTicket = () => {
        if (!id) return;
        setLoading(true);
        http.get(`/api/client/account/ticketpro/tickets/${id}`)
            .then((response) => {
                setData(response.data);
                window.dispatchEvent(new Event('ticketpro:read'));
            })
            .catch((err) => {
                setError(err.response?.data?.error || 'Failed to load ticket.');
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        fetchTicket();
    }, [id]);

    const uploadFile = async (file: File) => {
        setUploading(true);
        const formData = new FormData();
        formData.append('file', file);

        try {
            const response = await http.post('/api/client/account/ticketpro/attachments', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (response.data.success) {
                setAttachments((prev) => [...prev, {
                    id: response.data.attachment_id,
                    original_name: response.data.original_name,
                    size: response.data.size,
                }]);
            }
        } catch (err: any) {
            setError(err.response?.data?.error || 'File upload failed.');
        } finally {
            setUploading(false);
        }
    };

    const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
        const files = e.target.files;
        if (files) {
            Array.from(files).forEach(uploadFile);
        }
        e.target.value = '';
    };

    const handleDrop = useCallback((e: React.DragEvent) => {
        e.preventDefault();
        setDragOver(false);
        const files = e.dataTransfer.files;
        if (files) {
            Array.from(files).forEach(uploadFile);
        }
    }, []);

    const removeAttachment = (attId: number) => {
        setAttachments((prev) => prev.filter((a) => a.id !== attId));
    };

    const handleReply = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!replyMessage.trim()) return;

        setReplying(true);
        setError(null);

        try {
            await http.post(`/api/client/account/ticketpro/tickets/${id}/reply`, {
                message: replyMessage,
                attachment_ids: attachments.map((a) => a.id),
            });
            setReplyMessage('');
            setAttachments([]);
            fetchTicket();
        } catch (err: any) {
            setError(err.response?.data?.error || 'Failed to send reply.');
        } finally {
            setReplying(false);
        }
    };

    const handleClose = async () => {
        setClosing(true);
        setError(null);

        try {
            await http.post(`/api/client/account/ticketpro/tickets/${id}/close`);
            setConfirmClose(false);
            fetchTicket();
        } catch (err: any) {
            setError(err.response?.data?.error || 'Failed to close ticket.');
            setConfirmClose(false);
        } finally {
            setClosing(false);
        }
    };

    const formatSize = (bytes: number): string => {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    };

    const formatDate = (dateStr: string): string => {
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    if (!id) {
        return (
            <PageContentBlock title="Ticket">
                <div className="bg-red-500/20 border border-red-500 text-red-400 rounded-lg p-4">
                    <FontAwesomeIcon icon={faExclamationCircle} className="mr-2" />
                    No ticket ID provided.
                </div>
            </PageContentBlock>
        );
    }

    if (loading) {
        return (
            <PageContentBlock title="Ticket">
                <div className="flex justify-center items-center h-64">
                    <Spinner size="large" />
                </div>
            </PageContentBlock>
        );
    }

    if (error && !data) {
        return (
            <PageContentBlock title="Ticket">
                <div className="bg-red-500/20 border border-red-500 text-red-400 rounded-lg p-4">
                    <FontAwesomeIcon icon={faExclamationCircle} className="mr-2" />
                    {error}
                </div>
            </PageContentBlock>
        );
    }

    if (!data) return null;

    const { ticket, messages, can_close } = data;
    const isClosed = ticket.is_closed_state;

    return (
        <PageContentBlock title={`Ticket #${ticket.id}`}>
            {/* Back button */}
            <button
                onClick={() => history.push('/tickets')}
                className="flex items-center gap-2 text-neutral-400 hover:text-white mb-4 transition-colors"
            >
                <FontAwesomeIcon icon={faArrowLeft} />
                Back to overview
            </button>

            {/* Ticket Header */}
            <div className="border border-neutral-700 rounded-lg p-6 mb-6">
                <div className="flex items-start justify-between">
                    <div>
                        <h1 className="text-xl font-bold text-white mb-2">{ticket.subject}</h1>
                        <div className="flex items-center gap-4 flex-wrap">
                            <span
                                className="inline-block px-3 py-1 rounded text-sm text-white font-medium"
                                style={{ backgroundColor: ticket.status_color }}
                            >
                                {ticket.status_name}
                            </span>
                            <span className={`inline-block px-3 py-1 rounded text-sm text-white ${priorityColors[ticket.priority]}`}>
                                {priorityLabels[ticket.priority]}
                            </span>
                            <span className="text-neutral-400 text-sm">{ticket.department_name}</span>
                            <span className="text-neutral-500 text-sm">Created: {formatDate(ticket.created_at)}</span>
                        </div>
                    </div>
                    {can_close && !isClosed && (
                        confirmClose ? (
                            <div className="flex items-center gap-2">
                                <span className="text-neutral-400 text-sm">Are you sure?</span>
                                <button
                                    onClick={handleClose}
                                    disabled={closing}
                                    className="bg-red-600 hover:bg-red-500 text-white px-3 py-2 rounded-lg transition-colors text-sm"
                                >
                                    {closing ? 'Closing...' : 'Yes, close'}
                                </button>
                                <button
                                    onClick={() => setConfirmClose(false)}
                                    disabled={closing}
                                    className="bg-neutral-700 hover:bg-neutral-600 text-neutral-300 px-3 py-2 rounded-lg transition-colors text-sm"
                                >
                                    Cancel
                                </button>
                            </div>
                        ) : (
                            <button
                                onClick={() => setConfirmClose(true)}
                                className="bg-neutral-700 hover:bg-neutral-600 text-neutral-300 hover:text-white px-4 py-2 rounded-lg transition-colors flex items-center gap-2"
                            >
                                <FontAwesomeIcon icon={faLock} />
                                Close Ticket
                            </button>
                        )
                    )}
                </div>
            </div>

            {/* Error */}
            {error && (
                <div className="bg-red-500/20 border border-red-500 text-red-400 rounded-lg p-4 mb-6">
                    <FontAwesomeIcon icon={faExclamationCircle} className="mr-2" />
                    {error}
                </div>
            )}

            {/* Messages */}
            <div className="space-y-4 mb-6">
                {messages.map((msg) => (
                    <div
                        key={msg.id}
                        className={`rounded-lg p-5 ${
                            msg.is_admin_reply
                                ? 'bg-blue-900/20 border border-blue-800/50 ml-8'
                                : 'bg-neutral-800 border border-neutral-700 mr-8'
                        }`}
                    >
                        <div className="flex items-center gap-3 mb-3">
                            <div className={`w-8 h-8 rounded-full flex items-center justify-center ${
                                msg.is_admin_reply ? 'bg-blue-600' : 'bg-neutral-600'
                            }`}>
                                <FontAwesomeIcon
                                    icon={msg.is_admin_reply ? faUserShield : faUser}
                                    className="w-4 h-4 text-white"
                                />
                            </div>
                            <div>
                                <span className="text-white font-medium">{msg.username}</span>
                                {!!msg.is_admin_reply && (
                                    <span className="ml-2 text-xs bg-blue-600 text-white px-2 py-0.5 rounded">Staff</span>
                                )}
                            </div>
                            <span className="text-neutral-500 text-sm ml-auto">{formatDate(msg.created_at)}</span>
                        </div>
                        <div className="text-neutral-300 whitespace-pre-wrap leading-relaxed pl-11">
                            {msg.message}
                        </div>
                        {msg.attachments && msg.attachments.length > 0 && (
                            <div className="mt-3 pl-11 flex flex-wrap gap-2">
                                {msg.attachments.map((att) => (
                                    <a
                                        key={att.id}
                                        href={`/api/client/account/ticketpro/attachments/${att.id}`}
                                        className="inline-flex items-center gap-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-300 hover:text-white px-3 py-1.5 rounded text-sm transition-colors"
                                    >
                                        <FontAwesomeIcon icon={faDownload} className="text-blue-400" />
                                        {att.original_name}
                                        <span className="text-neutral-500 text-xs">({formatSize(att.size)})</span>
                                    </a>
                                ))}
                            </div>
                        )}
                    </div>
                ))}
            </div>

            {/* Reply Form */}
            {!isClosed ? (
                <div className="border border-neutral-700 rounded-lg p-6">
                    <h3 className="text-white font-medium mb-4">Write a Reply</h3>
                    <form onSubmit={handleReply}>
                        <textarea
                            value={replyMessage}
                            onChange={(e) => setReplyMessage(e.target.value)}
                            placeholder="Type your reply..."
                            className="w-full bg-neutral-700 border border-neutral-600 rounded-lg px-4 py-3 text-white placeholder-neutral-400 focus:border-blue-500 focus:outline-none resize-y min-h-[100px]"
                            rows={4}
                            maxLength={5000}
                            required
                        />

                        {/* File Upload Zone */}
                        <div
                            onDragOver={(e) => { e.preventDefault(); setDragOver(true); }}
                            onDragLeave={() => setDragOver(false)}
                            onDrop={handleDrop}
                            className={`mt-3 border-2 border-dashed rounded-lg p-4 text-center transition-colors ${
                                dragOver
                                    ? 'border-blue-500 bg-blue-500/10'
                                    : 'border-neutral-600'
                            }`}
                        >
                            <input
                                type="file"
                                multiple
                                onChange={handleFileSelect}
                                className="hidden"
                                id="reply-file-upload"
                            />
                            <label
                                htmlFor="reply-file-upload"
                                className="cursor-pointer text-neutral-400 hover:text-neutral-300 text-sm flex items-center justify-center gap-2"
                            >
                                <FontAwesomeIcon icon={faUpload} />
                                Attach files (drag & drop or click)
                            </label>
                        </div>

                        {uploading && (
                            <div className="flex items-center gap-2 mt-2 text-blue-400 text-sm">
                                <Spinner size="small" />
                                <span>Uploading...</span>
                            </div>
                        )}

                        {attachments.length > 0 && (
                            <div className="mt-2 space-y-1">
                                {attachments.map((att) => (
                                    <div key={att.id} className="flex items-center justify-between bg-neutral-700 rounded px-3 py-2">
                                        <div className="flex items-center gap-2 text-neutral-300 text-sm">
                                            <FontAwesomeIcon icon={faFile} className="text-blue-400" />
                                            <span>{att.original_name}</span>
                                            <span className="text-neutral-500 text-xs">({formatSize(att.size)})</span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => removeAttachment(att.id)}
                                            className="text-red-400 hover:text-red-300"
                                        >
                                            <FontAwesomeIcon icon={faTimes} />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}

                        <div className="mt-4 flex justify-end">
                            <button
                                type="submit"
                                disabled={replying || !replyMessage.trim()}
                                className="bg-blue-600 hover:bg-blue-500 disabled:bg-neutral-600 disabled:cursor-not-allowed text-white font-medium py-2.5 px-6 rounded-lg transition-colors flex items-center gap-2"
                            >
                                {replying ? (
                                    <>
                                        <Spinner size="small" />
                                        Sending...
                                    </>
                                ) : (
                                    <>
                                        <FontAwesomeIcon icon={faPaperPlane} />
                                        Send Reply
                                    </>
                                )}
                            </button>
                        </div>
                    </form>
                </div>
            ) : (
                <div className="border border-neutral-700 rounded-lg p-6 text-center">
                    <FontAwesomeIcon icon={faLock} className="w-8 h-8 text-neutral-500 mb-2" />
                    <p className="text-neutral-400">This ticket is closed. Replies are no longer possible.</p>
                </div>
            )}
        </PageContentBlock>
    );
};
