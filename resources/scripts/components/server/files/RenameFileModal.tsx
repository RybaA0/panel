import React, { useState, useRef, useEffect } from 'react';
import Modal, { RequiredModalProps } from '@/components/elements/Modal';
import { Form, Formik, FormikHelpers, FormikProps } from 'formik';
import Field from '@/components/elements/Field';
import { join } from 'pathe';
import renameFiles from '@/api/server/files/renameFiles';
import { ServerContext } from '@/state/server';
import tw from 'twin.macro';
import styled from 'styled-components';
import Button from '@/components/elements/Button';
import useFileManagerSwr from '@/plugins/useFileManagerSwr';
import useFlash from '@/plugins/useFlash';
import loadDirectory, { FileObject } from '@/api/server/files/loadDirectory';
import Spinner from '@/components/elements/Spinner';
import { FolderIcon, ChevronRightIcon, HomeIcon } from '@heroicons/react/solid';

interface FormikValues {
    name: string;
}

type OwnProps = RequiredModalProps & { files: string[]; useMoveTerminology?: boolean };

const FolderRow = styled.div<{ $selected?: boolean }>`
    ${tw`flex items-center px-3 py-2 cursor-pointer transition-colors rounded text-sm`}
    ${(props) => (props.$selected ? tw`bg-primary-500` : tw`bg-neutral-700 hover:bg-neutral-600`)}
    
    &:not(:last-child) {
        ${tw`mb-1`}
    }
`;

const BreadcrumbButton = styled.button`
    ${tw`px-2 py-1 rounded transition-colors text-xs`}
    ${tw`bg-neutral-700 hover:bg-neutral-600 text-neutral-200`}
    
    &:not(:last-child)::after {
        content: '/';
        ${tw`mx-1 text-neutral-500`}
    }
`;

const RenameFileModal = ({ files, useMoveTerminology, ...props }: OwnProps) => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { mutate } = useFileManagerSwr();
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const setSelectedFiles = ServerContext.useStoreActions((actions) => actions.files.setSelectedFiles);
    const formikRef = useRef<FormikProps<FormikValues>>(null);

    // Folder browser state
    const [loading, setLoading] = useState(false);
    const [currentPath, setCurrentPath] = useState('/');
    const [folders, setFolders] = useState<FileObject[]>([]);
    const [selectedFolder, setSelectedFolder] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (useMoveTerminology && props.visible) {
            loadFolders('/');
        }
    }, [useMoveTerminology, props.visible]);

    const loadFolders = async (path: string) => {
        setLoading(true);
        setError(null);
        try {
            const filesList = await loadDirectory(uuid, path);
            const dirs = filesList.filter((f) => !f.isFile);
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

    const handleSelectFolder = (folderName: string) => {
        setSelectedFolder(folderName);
        if (formikRef.current) {
            const targetPath = currentPath === '/' ? folderName : `${currentPath.substring(1)}/${folderName}`;
            formikRef.current.setFieldValue('name', targetPath);
        }
    };

    const handleSelectCurrentFolder = () => {
        if (formikRef.current) {
            const relativePath = currentPath === '/' ? '' : currentPath.substring(1);
            formikRef.current.setFieldValue('name', relativePath);
            setSelectedFolder(null);
        }
    };

    const submit = ({ name }: FormikValues, { setSubmitting }: FormikHelpers<FormikValues>) => {
        clearFlashes('files');

        const len = name.split('/').length;
        if (files.length === 1) {
            if (!useMoveTerminology && len === 1) {
                mutate((data) => data.map((f) => (f.name === files[0] ? { ...f, name } : f)), false);
            } else if (useMoveTerminology || len > 1) {
                mutate((data) => data.filter((f) => f.name !== files[0]), false);
            }
        }

        let data;
        if (useMoveTerminology && files.length > 1) {
            // Multiple files - move to folder
            data = files.map((f) => ({ from: f, to: join(name, f) }));
        } else if (useMoveTerminology && files.length === 1) {
            // Single file in move mode - check if name is a folder or includes filename
            const isFolder = !name.includes('.') && name.split('/').every(part => part.length > 0);
            if (isFolder) {
                // Moving to folder - append original filename
                data = files.map((f) => ({ from: f, to: join(name, f) }));
            } else {
                // Renaming/moving with new name
                data = files.map((f) => ({ from: f, to: name }));
            }
        } else {
            // Rename mode
            data = files.map((f) => ({ from: f, to: name }));
        }

        renameFiles(uuid, directory, data)
            .then((): Promise<any> => (files.length > 0 ? mutate() : Promise.resolve()))
            .then(() => setSelectedFiles([]))
            .catch((error) => {
                mutate();
                setSubmitting(false);
                clearAndAddHttpError({ key: 'files', error });
            })
            .then(() => props.onDismissed());
    };

    return (
        <Formik onSubmit={submit} initialValues={{ name: files.length > 1 ? '' : files[0] || '' }} innerRef={formikRef}>
            {({ isSubmitting, values }) => (
                <Modal {...props} dismissable={!isSubmitting} showSpinnerOverlay={isSubmitting}>
                    <Form css={tw`m-0`}>
                        {useMoveTerminology ? (
                            <div>
                                {/* Folder Browser */}
                                <div css={tw`mb-4`}>
                                    <label css={tw`block text-sm font-medium text-neutral-300 mb-2`}>
                                        Select Destination Folder
                                    </label>

                                    {/* Breadcrumbs */}
                                    <div css={tw`flex items-center mb-3 flex-wrap gap-1`}>
                                        <BreadcrumbButton type="button" onClick={() => handleBreadcrumbClick(-1)}>
                                            <div css={tw`flex items-center`}>
                                                <HomeIcon css={tw`w-3 h-3 mr-1`} />
                                                Root
                                            </div>
                                        </BreadcrumbButton>
                                        {getBreadcrumbs().map((part, index) => (
                                            <BreadcrumbButton
                                                key={index}
                                                type="button"
                                                onClick={() => handleBreadcrumbClick(index)}
                                            >
                                                {part}
                                            </BreadcrumbButton>
                                        ))}
                                    </div>

                                    {/* Folders List */}
                                    <div css={tw`bg-neutral-800 rounded-lg p-3 max-h-[300px] overflow-y-auto mb-3`}>
                                        {loading ? (
                                            <div css={tw`flex items-center justify-center py-8`}>
                                                <Spinner size="base" />
                                            </div>
                                        ) : error ? (
                                            <div css={tw`text-center py-4`}>
                                                <p css={tw`text-red-400 text-sm`}>{error}</p>
                                            </div>
                                        ) : folders.length === 0 ? (
                                            <div css={tw`text-center py-4`}>
                                                <FolderIcon css={tw`w-8 h-8 text-neutral-600 mx-auto mb-2`} />
                                                <p css={tw`text-neutral-400 text-sm`}>No subfolders</p>
                                            </div>
                                        ) : (
                                            <div>
                                                {folders.map((folder) => (
                                                    <FolderRow
                                                        key={folder.name}
                                                        $selected={selectedFolder === folder.name}
                                                        onClick={() => handleSelectFolder(folder.name)}
                                                    >
                                                        <FolderIcon css={tw`w-4 h-4 mr-2 text-yellow-500 flex-shrink-0`} />
                                                        <span css={tw`flex-1 text-neutral-200 truncate`}>
                                                            {folder.name}
                                                        </span>
                                                        <ChevronRightIcon
                                                            css={tw`w-4 h-4 text-neutral-400 cursor-pointer hover:text-neutral-200 flex-shrink-0`}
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

                                    <Button
                                        type="button"
                                        onClick={handleSelectCurrentFolder}
                                        css={tw`w-full mb-3 bg-neutral-600 hover:bg-neutral-500`}
                                    >
                                        Use Current Folder ({currentPath === '/' ? 'Root' : currentPath})
                                    </Button>
                                </div>

                                {/* Manual Path Input */}
                                <div css={tw`mb-4`}>
                                    <Field
                                        type={'string'}
                                        id={'file_name'}
                                        name={'name'}
                                        label={'Or Enter Path Manually'}
                                        description={'Enter the new name and directory relative to the current directory.'}
                                    />
                                </div>

                                <p css={tw`text-xs mt-2 text-neutral-400 mb-4`}>
                                    <strong css={tw`text-neutral-200`}>Destination:</strong>
                                    &nbsp;/home/container/
                                    {join(directory, values.name).replace(/^(\.\.\/|\/)+/, '')}
                                </p>

                                <div css={tw`flex justify-end`}>
                                    <Button css={tw`w-full sm:w-auto`}>Move Files</Button>
                                </div>
                            </div>
                        ) : (
                            <div css={[tw`flex flex-wrap items-end`]}>
                                <div css={tw`w-full sm:flex-1 sm:mr-4`}>
                                    <Field type={'string'} id={'file_name'} name={'name'} label={'File Name'} autoFocus />
                                </div>
                                <div css={tw`w-full sm:w-auto mt-4 sm:mt-0`}>
                                    <Button css={tw`w-full`}>Rename</Button>
                                </div>
                            </div>
                        )}
                    </Form>
                </Modal>
            )}
        </Formik>
    );
};

export default RenameFileModal;
