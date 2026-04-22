import React, { useState, useEffect } from 'react';
import { Dialog } from '@/components/elements/dialog';
import { Button } from '@/components/elements/button/index';
import tw from 'twin.macro';
import styled from 'styled-components';
import loadDirectory, { FileObject } from '@/api/server/files/loadDirectory';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import { FolderIcon, ChevronRightIcon, HomeIcon } from '@heroicons/react/solid';

const FolderRow = styled.div<{ $selected?: boolean }>`
    ${tw`flex items-center px-4 py-3 cursor-pointer transition-colors rounded`}
    ${(props) => (props.$selected ? tw`bg-primary-500` : tw`bg-neutral-700 hover:bg-neutral-600`)}
    
    &:not(:last-child) {
        ${tw`mb-2`}
    }
`;

const BreadcrumbButton = styled.button`
    ${tw`px-3 py-1 rounded transition-colors text-sm`}
    ${tw`bg-neutral-700 hover:bg-neutral-600 text-neutral-200`}
    
    &:not(:last-child)::after {
        content: '/';
        ${tw`mx-2 text-neutral-500`}
    }
`;

interface FolderSelectModalProps {
    visible: boolean;
    onDismissed: () => void;
    onFolderSelected: (path: string) => void;
    currentDirectory: string;
}

const FolderSelectModal: React.FC<FolderSelectModalProps> = ({
    visible,
    onDismissed,
    onFolderSelected,
    currentDirectory,
}) => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [loading, setLoading] = useState(false);
    const [currentPath, setCurrentPath] = useState('/');
    const [folders, setFolders] = useState<FileObject[]>([]);
    const [selectedFolder, setSelectedFolder] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (visible) {
            loadFolders('/');
        }
    }, [visible]);

    const loadFolders = async (path: string) => {
        setLoading(true);
        setError(null);
        try {
            const files = await loadDirectory(uuid, path);
            // Filter only directories
            const dirs = files.filter((f) => !f.isFile);
            setFolders(dirs);
            setCurrentPath(path);
            setSelectedFolder(null);
        } catch (err: any) {
            setError(err.message || 'Failed to load folders');
        } finally {
            setLoading(false);
        }
    };

    const handleFolderClick = (folderName: string) => {
        const newPath = currentPath === '/' ? `/${folderName}` : `${currentPath}/${folderName}`;
        loadFolders(newPath);
    };

    const handleBreadcrumbClick = (index: number) => {
        if (index === -1) {
            loadFolders('/');
        } else {
            const parts = currentPath.split('/').filter(Boolean);
            const newPath = '/' + parts.slice(0, index + 1).join('/');
            loadFolders(newPath);
        }
    };

    const getBreadcrumbs = () => {
        if (currentPath === '/') return [];
        return currentPath.split('/').filter(Boolean);
    };

    const handleSelectCurrentFolder = () => {
        onFolderSelected(currentPath);
        onDismissed();
    };

    const handleSelectFolder = (folderName: string) => {
        setSelectedFolder(folderName);
    };

    const handleConfirmSelection = () => {
        if (selectedFolder) {
            const targetPath = currentPath === '/' ? `/${selectedFolder}` : `${currentPath}/${selectedFolder}`;
            onFolderSelected(targetPath);
        } else {
            onFolderSelected(currentPath);
        }
        onDismissed();
    };

    return (
        <Dialog open={visible} onClose={onDismissed} title="Select Destination Folder" css={tw`max-w-2xl`}>
            <div css={tw`text-sm text-neutral-400 mb-4`}>
                Choose a folder where you want to move the selected files
            </div>

            {/* Breadcrumbs */}
            <div css={tw`flex items-center mb-4 flex-wrap gap-1`}>
                <BreadcrumbButton type="button" onClick={() => handleBreadcrumbClick(-1)}>
                    <div css={tw`flex items-center`}>
                        <HomeIcon css={tw`w-4 h-4 mr-1`} />
                        Root
                    </div>
                </BreadcrumbButton>
                {getBreadcrumbs().map((part, index) => (
                    <BreadcrumbButton key={index} type="button" onClick={() => handleBreadcrumbClick(index)}>
                        {part}
                    </BreadcrumbButton>
                ))}
            </div>

            {/* Current Path Display */}
            <div css={tw`bg-neutral-900 rounded p-3 mb-4`}>
                <p css={tw`text-xs text-neutral-500 mb-1`}>Current Location:</p>
                <p css={tw`text-sm text-neutral-200 font-mono`}>
                    /home/container{currentPath === '/' ? '' : currentPath}
                </p>
            </div>

            {/* Folders List */}
            <div css={tw`bg-neutral-800 rounded-lg p-4 min-h-[300px] max-h-[400px] overflow-y-auto`}>
                {loading ? (
                    <div css={tw`flex items-center justify-center py-12`}>
                        <Spinner size="large" />
                    </div>
                ) : error ? (
                    <div css={tw`text-center py-8`}>
                        <p css={tw`text-red-400`}>{error}</p>
                        <Button css={tw`mt-4`} onClick={() => loadFolders(currentPath)}>
                            Retry
                        </Button>
                    </div>
                ) : folders.length === 0 ? (
                    <div css={tw`text-center py-8`}>
                        <FolderIcon css={tw`w-12 h-12 text-neutral-600 mx-auto mb-3`} />
                        <p css={tw`text-neutral-400`}>No subfolders in this directory</p>
                        <p css={tw`text-xs text-neutral-500 mt-2`}>You can still select this folder as destination</p>
                    </div>
                ) : (
                    <div>
                        {folders.map((folder) => (
                            <FolderRow
                                key={folder.name}
                                $selected={selectedFolder === folder.name}
                                onClick={() => handleSelectFolder(folder.name)}
                                onDoubleClick={() => handleFolderClick(folder.name)}
                            >
                                <FolderIcon css={tw`w-5 h-5 mr-3 text-yellow-500`} />
                                <span css={tw`flex-1 text-neutral-200`}>{folder.name}</span>
                                <ChevronRightIcon
                                    css={tw`w-5 h-5 text-neutral-400 cursor-pointer hover:text-neutral-200`}
                                    onClick={(e: React.MouseEvent) => {
                                        e.stopPropagation();
                                        handleFolderClick(folder.name);
                                    }}
                                />
                            </FolderRow>
                        ))}
                    </div>
                )}
            </div>

            {/* Helper Text */}
            <div css={tw`mt-3 text-xs text-neutral-500`}>
                <p>• Click on a folder to select it</p>
                <p>• Double-click or click the arrow to open a folder</p>
                <p>• Use breadcrumbs to navigate back</p>
            </div>

            {/* Actions */}
            <div css={tw`flex justify-between items-center mt-6`}>
                <Button variant={Button.Variants.Secondary} onClick={onDismissed}>
                    Cancel
                </Button>
                <div css={tw`flex space-x-3`}>
                    <Button variant={Button.Variants.Secondary} onClick={handleSelectCurrentFolder}>
                        Select Current Folder
                    </Button>
                    <Button onClick={handleConfirmSelection} disabled={!selectedFolder && currentPath === '/'}>
                        {selectedFolder ? `Move to "${selectedFolder}"` : 'Move Here'}
                    </Button>
                </div>
            </div>
        </Dialog>
    );
};

export default FolderSelectModal;