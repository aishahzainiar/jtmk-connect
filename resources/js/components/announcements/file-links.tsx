import { Paperclip } from 'lucide-react';
import type { AnnouncementFile } from '@/components/announcements/announcement-fields';

export function FileLinks({ files }: { files: AnnouncementFile[] }) {
    return (
        <ul className="mt-1.5 space-y-1 text-sm">
            {files.map((file) => (
                <li key={file.id}>
                    <a
                        href={file.url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-start gap-1.5 text-primary underline-offset-4 hover:underline"
                    >
                        <Paperclip
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span className="min-w-0 break-all">
                            {file.name} ({file.size})
                        </span>
                    </a>
                </li>
            ))}
        </ul>
    );
}
