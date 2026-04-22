import React, { useEffect, useState, useCallback } from 'react';
import { useHistory } from 'react-router-dom';
import http from '@/api/http';
import PageContentBlock from '@/components/elements/PageContentBlock';
import Spinner from '@/components/elements/Spinner';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faTicketAlt,
    faArrowLeft,
    faPaperPlane,
    faUpload,
    faTimes,
    faFile,
    faExclamationCircle,
} from '@fortawesome/free-solid-svg-icons';
import { useTranslation } from 'react-i18next';

interface Department {
    id: number;
    name: string;
    description: string | null;
}

interface UploadedFile {
    id: number;
    original_name: string;
    size: number;
}

export default () => {
    const { t } = useTranslation('dashboard/tickets');
    const history = useHistory();
    
    const priorities = [
        { value: 'low', label: t('priority.low'), color: 'bg-gray-500 hover:bg-gray-400' },
        { value: 'medium', label: t('priority.medium'), color: 'bg-blue-500 hover:bg-blue-400' },
        { value: 'high', label: t('priority.high'), color: 'bg-yellow-500 hover:bg-yellow-400' },
        { value: 'critical', label: t('priority.critical'), color: 'bg-red-500 hover:bg-red-400' },
    ];
    const [departments, setDepartments] = useState<Department[]>([]);
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const [departmentId, setDepartmentId] = useState<number | null>(null);
    const [priority, setPriority] = useState('medium');
    const [subject, setSubject] = useState('');
    const [message, setMessage] = useState('');
    const [attachments, setAttachments] = useState<UploadedFile[]>([]);
    const [uploading, setUploading] = useState(false);
    const [dragOver, setDragOver] = useState(false);

    useEffect(() => {
        http.get('/api/client/account/ticketpro/departments')
            .then((response) => {
                setDepartments(response.data.departments);
                if (response.data.departments.length > 0) {
                    setDepartmentId(response.data.departments[0].id);
                }
            })
            .catch(() => setError('Failed to load departments.'))
            .finally(() => setLoading(false));
    }, []);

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

    const removeAttachment = (id: number) => {
        setAttachments((prev) => prev.filter((a) => a.id !== id));
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setError(null);

        if (!departmentId || !subject || !message) {
            setError('Please fill in all required fields.');
            return;
        }

        setSubmitting(true);

        try {
            const response = await http.post('/api/client/account/ticketpro/tickets', {
                department_id: departmentId,
                priority,
                subject,
                message,
                attachment_ids: attachments.map((a) => a.id),
            });

            if (response.data.success) {
                history.push(`/tickets?id=${response.data.ticket_id}`);
            } else {
                setError(response.data.error || 'Failed to create ticket.');
            }
        } catch (err: any) {
            setError(err.response?.data?.error || err.response?.data?.message || 'Failed to create ticket.');
        } finally {
            setSubmitting(false);
        }
    };

    const formatSize = (bytes: number): string => {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    };

    if (loading) {
        return (
            <PageContentBlock title={t('create.title')}>
                <div className="flex justify-center items-center h-64">
                    <Spinner size="large" />
                </div>
            </PageContentBlock>
        );
    }

    return (
        <PageContentBlock title={t('create.title')}>
            {/* Back button */}
            <button
                onClick={() => history.push('/tickets')}
                className="flex items-center gap-2 text-neutral-400 hover:text-white mb-4 transition-colors"
            >
                <FontAwesomeIcon icon={faArrowLeft} />
                {t('detail.back')}
            </button>

            {/* Header */}
            <div className="rounded-lg p-6 mb-6">
                <div className="flex items-center gap-4">
                    <div className="bg-white/20 rounded-full p-3">
                        <FontAwesomeIcon icon={faTicketAlt} className="w-6 h-6 text-white" />
                    </div>
                    <div>
                        <h1 className="text-xl font-bold text-white">{t('create.title')}</h1>
                        <p className="text-blue-100">{t('create.description')}</p>
                    </div>
                </div>
            </div>

            {/* Error */}
            {error && (
                <div className="bg-red-500/20 border border-red-500 text-red-400 rounded-lg p-4 mb-6">
                    <FontAwesomeIcon icon={faExclamationCircle} className="mr-2" />
                    {error}
                </div>
            )}

            <form onSubmit={handleSubmit}>
                <div className="space-y-3">
                    {/* Department */}
                    <div className="rounded-lg p-4">
                        <label className="block text-white font-medium mb-2">{t('create.department')}</label>
                        <select
                            value={departmentId || ''}
                            onChange={(e) => setDepartmentId(Number(e.target.value))}
                            className="w-full bg-neutral-700 border border-neutral-600 rounded-lg px-4 py-3 text-white focus:border-blue-500 focus:outline-none"
                        >
                            {departments.map((dept) => (
                                <option key={dept.id} value={dept.id}>{dept.name}</option>
                            ))}
                        </select>
                    </div>

                    {/* Priority */}
                    <div className="rounded-lg p-4">
                        <label className="block text-white font-medium mb-2">{t('create.priority')}</label>
                        <div className="flex gap-3">
                            {priorities.map((p) => (
                                <button
                                    key={p.value}
                                    type="button"
                                    onClick={() => setPriority(p.value)}
                                    className={`flex-1 py-3 px-4 rounded-lg font-medium transition-all text-white ${p.color} ${
                                        priority === p.value
                                            ? 'ring-2 ring-white ring-offset-2 ring-offset-neutral-800 scale-105'
                                            : 'opacity-60'
                                    }`}
                                >
                                    {p.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Subject */}
                    <div className="rounded-lg p-4">
                        <label className="block text-white font-medium mb-2">{t('create.subject')}</label>
                        <input
                            type="text"
                            value={subject}
                            onChange={(e) => setSubject(e.target.value)}
                            placeholder={t('create.subject_placeholder')}
                            className="w-full bg-neutral-700 border border-neutral-600 rounded-lg px-4 py-3 text-white placeholder-neutral-400 focus:border-blue-500 focus:outline-none"
                            maxLength={255}
                            required
                        />
                    </div>

                    {/* Message */}
                    <div className="rounded-lg p-4">
                        <label className="block text-white font-medium mb-2">{t('create.message')}</label>
                        <textarea
                            value={message}
                            onChange={(e) => setMessage(e.target.value)}
                            placeholder={t('create.message_placeholder')}
                            className="w-full bg-neutral-700 border border-neutral-600 rounded-lg px-4 py-3 text-white placeholder-neutral-400 focus:border-blue-500 focus:outline-none resize-y min-h-[150px]"
                            rows={6}
                            maxLength={5000}
                            required
                        />
                        <p className="text-neutral-500 text-sm mt-2">{message.length} / 5000</p>
                    </div>

                    {/* File Upload */}
                    <div className="rounded-lg p-4">
                        <label className="block text-white font-medium mb-2">{t('create.attachments')}</label>
                        <div
                            onDragOver={(e) => { e.preventDefault(); setDragOver(true); }}
                            onDragLeave={() => setDragOver(false)}
                            onDrop={handleDrop}
                            className={`border-2 border-dashed rounded-lg p-8 text-center transition-colors ${
                                dragOver
                                    ? 'border-blue-500 bg-blue-500/10'
                                    : 'border-neutral-600 hover:border-neutral-500'
                            }`}
                        >
                            <FontAwesomeIcon icon={faUpload} className="w-8 h-8 text-neutral-400 mb-3" />
                            <p className="text-neutral-400 mb-2">Drag files here or click to browse</p>
                            <input
                                type="file"
                                multiple
                                onChange={handleFileSelect}
                                className="hidden"
                                id="file-upload"
                            />
                            <label
                                htmlFor="file-upload"
                                className="inline-block bg-neutral-700 hover:bg-neutral-600 text-white px-4 py-2 rounded cursor-pointer transition-colors"
                            >
                                Choose Files
                            </label>
                        </div>

                        {uploading && (
                            <div className="flex items-center gap-2 mt-3 text-blue-400">
                                <Spinner size="small" />
                                <span>Uploading...</span>
                            </div>
                        )}

                        {attachments.length > 0 && (
                            <div className="mt-3 space-y-2">
                                {attachments.map((att) => (
                                    <div key={att.id} className="flex items-center justify-between bg-neutral-700 rounded px-3 py-2">
                                        <div className="flex items-center gap-2 text-neutral-300">
                                            <FontAwesomeIcon icon={faFile} className="text-blue-400" />
                                            <span className="text-sm">{att.original_name}</span>
                                            <span className="text-xs text-neutral-500">({formatSize(att.size)})</span>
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
                    </div>

                    {/* Submit */}
                    <button
                        type="submit"
                        disabled={submitting || !subject || !message || !departmentId}
                        className="w-full bg-blue-600 hover:bg-blue-500 disabled:bg-neutral-600 disabled:cursor-not-allowed text-white font-semibold py-4 px-6 rounded-lg transition-colors flex items-center justify-center gap-2 text-lg"
                    >
                        {submitting ? (
                            <>
                                <Spinner size="small" />
                                {t('create.submitting')}
                            </>
                        ) : (
                            <>
                                <FontAwesomeIcon icon={faPaperPlane} />
                                {t('create.submit')}
                            </>
                        )}
                    </button>
                </div>
            </form>
        </PageContentBlock>
    );
};
