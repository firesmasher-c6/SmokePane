import Spinner from '@/components/elements/Spinner';
import React, { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { useHistory, useLocation } from 'react-router-dom';
import axios from 'axios';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faArrowDown, faArrowLeft, faArrowUp, faBoxOpen, faCheck, faClone, faCut, faDownload, faEllipsisV, faEye,
    faChevronLeft, faChevronRight, faFileArchive, faFileMedical, faFolder, faFolderOpen, faFolderPlus, faLevelUpAlt, faLink, faPaste,
    faPen, faSearch, faShieldAlt, faSyncAlt, faTrashAlt, faUpload,
} from '@fortawesome/free-solid-svg-icons';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import loadDirectory, { FileObject } from '@/api/server/files/loadDirectory';
import createDirectory from '@/api/server/files/createDirectory';
import renameFiles from '@/api/server/files/renameFiles';
import deleteFiles from '@/api/server/files/deleteFiles';
import compressFiles from '@/api/server/files/compressFiles';
import decompressFiles from '@/api/server/files/decompressFiles';
import copyFile from '@/api/server/files/copyFile';
import chmodFiles from '@/api/server/files/chmodFiles';
import saveFileContents from '@/api/server/files/saveFileContents';
import getFileDownloadUrl from '@/api/server/files/getFileDownloadUrl';
import { pull } from '@/components/server/addons/lib';
import getFileUploadUrl from '@/api/server/files/getFileUploadUrl';
import { httpErrorToHuman } from '@/api/http';
import { encodePathSegments, hashToPath } from '@/helpers';
import { usePermissions } from '@/plugins/usePermissions';
import FilePreview from './FilePreview';
import confirmDialog from '@/components/smokepane/dialog';
import TrashBin from './TrashBin';
import useConfig from '@/components/smokepane/config';
import { lookFor, previewType } from './fileTypes';

type SortKey = 'name' | 'size' | 'modified';
type Upload = { file: File; rel: string };
type Item = { label: string; icon: any; run: () => void; danger?: boolean; hint?: string; disabled?: boolean } | 'sep';
type Ask = { title: string; label?: string; initial?: string; text?: string; submit: string; run: (value: string) => void };

const join = (...parts: string[]) => '/' + parts.join('/').split('/').filter(Boolean).join('/');
const size = (b: number) => {
    const i = b > 0 ? Math.min(4, Math.floor(Math.log(b) / Math.log(1024))) : 0;
    return `${(b / 1024 ** i).toFixed(i ? 1 : 0)} ${['B', 'KB', 'MB', 'GB', 'TB'][i]}`;
};
const Modal = ({ onClose, className, children }: { onClose: () => void; className?: string; children: React.ReactNode }) => {
    const ref = useRef<HTMLDialogElement>(null);
    useEffect(() => {
        ref.current?.showModal();
    }, []);
    return (
        <dialog ref={ref} className={className} onClose={onClose}>
            {children}
        </dialog>
    );
};

const Prompt = ({ ask, onClose }: { ask: Ask; onClose: () => void }) => {
    const [value, setValue] = useState(ask.initial || '');
    return (
        <Modal onClose={onClose}>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    if (ask.label && !value.trim()) return;
                    onClose();
                    ask.run(value.trim());
                }}
            >
                <h2 className={'break-words'}>{ask.title}</h2>
                {ask.text && <p className={'mt-2 text-sm text-mute'}>{ask.text}</p>}
                {ask.label && (
                    <label className={'mt-4 block text-sm'}>
                        {ask.label}
                        <input autoFocus className={'mt-1 w-full'} value={value} onChange={(e) => setValue(e.target.value)} />
                    </label>
                )}
                <div className={'mt-5 flex justify-end gap-2'}>
                    <button type={'button'} className={'btn btn-ghost'} onClick={onClose}>
                        Cancel
                    </button>
                    <button type={'submit'} className={'btn'}>
                        {ask.submit}
                    </button>
                </div>
            </form>
        </Modal>
    );
};

const Menu = ({ x, y, items, onClose }: { x: number; y: number; items: Item[]; onClose: () => void }) => {
    const ref = useRef<HTMLDivElement>(null);
    const [pos, setPos] = useState({ left: x, top: y });
    useLayoutEffect(() => {
        const r = ref.current!.getBoundingClientRect();
        setPos({ left: Math.max(8, Math.min(x, window.innerWidth - r.width - 8)), top: Math.max(8, Math.min(y, window.innerHeight - r.height - 8)) });
    }, [x, y]);
    useEffect(() => {
        ref.current?.querySelector<HTMLButtonElement>('button:not(:disabled)')?.focus({ preventScroll: true });
        const away = (e: Event) => !ref.current?.contains(e.target as Node) && onClose();
        document.addEventListener('mousedown', away);
        window.addEventListener('resize', onClose);
        window.addEventListener('scroll', away, true);
        return () => {
            document.removeEventListener('mousedown', away);
            window.removeEventListener('resize', onClose);
            window.removeEventListener('scroll', away, true);
        };
    }, []);
    const key = (e: React.KeyboardEvent) => {
        const all = Array.from(ref.current!.querySelectorAll<HTMLButtonElement>('button:not(:disabled)'));
        const i = all.indexOf(document.activeElement as HTMLButtonElement);
        if (e.key === 'Escape' || e.key === 'Tab') onClose();
        else if (e.key === 'ArrowDown') all[(i + 1) % all.length]?.focus();
        else if (e.key === 'ArrowUp') all[(i - 1 + all.length) % all.length]?.focus();
        else return;
        e.preventDefault();
        e.stopPropagation();
    };
    return (
        <div ref={ref} role={'menu'} className={'ctx'} style={pos} onKeyDown={key} onContextMenu={(e) => e.preventDefault()}>
            {items.map((it, i) =>
                it === 'sep' ? (
                    <hr key={i} />
                ) : (
                    <button
                        key={i}
                        type={'button'}
                        role={'menuitem'}
                        disabled={it.disabled}
                        data-danger={it.danger || undefined}
                        onClick={() => {
                            onClose();
                            it.run();
                        }}
                    >
                        <FontAwesomeIcon icon={it.icon} fixedWidth />
                        <span className={'truncate'}>{it.label}</span>
                        {it.hint && <kbd>{it.hint}</kbd>}
                    </button>
                )
            )}
        </div>
    );
};

/** Files of a dropped folder, keeping their relative paths. */
const walk = async (entry: any, prefix: string, out: Upload[], dirs: string[]): Promise<void> => {
    if (entry.isFile) {
        const file = await new Promise<File>((res, rej) => entry.file(res, rej));
        out.push({ file, rel: prefix + file.name });
        return;
    }
    const reader = entry.createReader();
    const kids: any[] = [];
    for (;;) {
        const batch = await new Promise<any[]>((res, rej) => reader.readEntries(res, rej));
        if (!batch.length) break;
        kids.push(...batch);
    }
    if (!kids.length) dirs.push(prefix + entry.name);
    for (const kid of kids) await walk(kid, prefix + entry.name + '/', out, dirs);
};

export default () => {
    const history = useHistory();
    const { hash } = useLocation();
    const id = ServerContext.useStoreState((s) => s.server.data!.id);
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const setDirectory = ServerContext.useStoreActions((a) => a.files.setDirectory);
    const dir = join(hashToPath(hash));
    const [canCreate, canUpdate, canDelete, canArchive, canRead] = usePermissions([
        'file.create', 'file.update', 'file.delete', 'file.archive', 'file.read-content',
    ]);

    const [files, setFiles] = useState<FileObject[]>();
    const [error, setError] = useState('');
    const [sel, setSel] = useState<string[]>([]);
    const [query, setQuery] = useState('');
    const [sort, setSort] = useState<{ key: SortKey; by: 1 | -1 }>({ key: 'name', by: 1 });
    const [clip, setClip] = useState<{ dir: string; names: string[] }>();
    const [menu, setMenu] = useState<{ x: number; y: number; row: boolean }>();
    const [ask, setAsk] = useState<Ask>();
    const config = useConfig();
    const [trash, setTrash] = useState(false);
    const [preview, setPreview] = useState<FileObject>();
    const [progress, setProgress] = useState<{ done: number; total: number; name: string; bytes: number; all: number }>();
    const [drag, setDrag] = useState(false);
    const [dropOn, setDropOn] = useState('');
    const [busy, setBusy] = useState(false);
    const anchor = useRef('');
    const dragged = useRef<string[]>();
    const cancel = useRef<() => void>();
    const picker = useRef<HTMLInputElement>(null);
    const folderPicker = useRef<HTMLInputElement>(null);
    const current = useRef(dir);
    current.current = dir;

    const load = useCallback(
        () =>
            loadDirectory(uuid, dir)
                .then((list) => {
                    if (current.current !== dir) return;
                    setFiles(list);
                    setSel((s) => s.filter((n) => list.some((f) => f.name === n)));
                })
                .catch((e) => current.current === dir && (setFiles((f) => f || []), setError(httpErrorToHuman(e)))),
        [uuid, dir]
    );

    useEffect(() => {
        setDirectory(dir);
        setFiles(undefined);
        setSel([]);
        setQuery('');
        setError('');
        load();
    }, [load]);

    const go = (path: string) => history.push(`/server/${id}/files${path === '/' ? '' : `#${encodePathSegments(path)}`}`);
    const edit = (name: string) => history.push(`/server/${id}/files/edit#${encodePathSegments(join(dir, name))}`);

    const run = (work: () => Promise<unknown>) => {
        setBusy(true);
        setError('');
        work()
            .catch((e) => !axios.isCancel(e) && setError(httpErrorToHuman(e)))
            .then(load)
            .then(() => setBusy(false));
    };

    const view = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return (files || [])
            .filter((f) => f.name.toLowerCase().includes(needle))
            .sort((a, b) => {
                if (a.isFile !== b.isFile) return a.isFile ? 1 : -1;
                const d =
                    sort.key === 'size'
                        ? a.size - b.size
                        : sort.key === 'modified'
                        ? a.modifiedAt.getTime() - b.modifiedAt.getTime()
                        : a.name.localeCompare(b.name, undefined, { numeric: true });
                return d * sort.by;
            });
    }, [files, query, sort]);
    const names = view.map((f) => f.name);
    const selected = (files || []).filter((f) => sel.includes(f.name));
    const all = view.length > 0 && view.every((f) => sel.includes(f.name));

    const only = (n: string) => {
        anchor.current = n;
        setSel([n]);
    };
    const toggle = (n: string) => {
        anchor.current = n;
        setSel((s) => (s.includes(n) ? s.filter((x) => x !== n) : [...s, n]));
    };
    const range = (n: string) => {
        const a = names.indexOf(anchor.current);
        const b = names.indexOf(n);
        if (a < 0) return only(n);
        setSel(names.slice(Math.min(a, b), Math.max(a, b) + 1));
    };

    const download = (name: string) =>
        getFileDownloadUrl(uuid, join(dir, name))
            .then((url) => {
                window.location.assign(url);
            })
            .catch((e) => setError(httpErrorToHuman(e)));

    const open = (f: FileObject) => {
        if (!f.isFile) return go(join(dir, f.name));
        if (previewType(f.name) && canRead) return setPreview(f);
        if (f.isArchiveType() && canCreate) return extract(f.name);
        if (f.isEditable() && canRead) return edit(f.name);
        download(f.name);
    };

    const extract = (name: string) =>
        setAsk({
            title: `Extract ${name}?`,
            text: 'Files with the same names in this folder are overwritten.',
            submit: 'Extract',
            run: () => run(() => decompressFiles(uuid, dir, name)),
        });
    const move = (from: string, list: string[], to: string) =>
        run(async () => {
            await renameFiles(uuid, '/', list.map((n) => ({ from: join(from, n).slice(1), to: join(to, n).slice(1) })));
            setClip(undefined);
            setSel([]);
        });
    const paste = () => clip && clip.dir !== dir && move(clip.dir, clip.names, dir);
    const archive = (list: string[]) => run(() => compressFiles(uuid, dir, list));
    const zipDownload = (list: string[]) =>
        run(async () => {
            const zip = await compressFiles(uuid, dir, list);
            await download(zip.name);
        });

    const askNew = (folder: boolean) =>
        setAsk({
            title: folder ? 'New folder' : 'New file',
            label: 'Name',
            submit: 'Create',
            run: (name) => run(() => (folder ? createDirectory(uuid, dir, name) : saveFileContents(uuid, join(dir, name), ''))),
        });
    const askUrl = () =>
        setAsk({
            title: 'Upload from URL',
            text: `The server downloads the file into ${dir}.`,
            label: 'Link, starting with http or https',
            submit: 'Upload',
            run: (url) => run(() => pull(uuid, url, dir, '')),
        });
    const askRename = (name: string) =>
        setAsk({
            title: 'Rename',
            label: 'New name',
            initial: name,
            submit: 'Rename',
            run: (to) => to !== name && run(() => renameFiles(uuid, dir, [{ from: name, to }])),
        });
    const askMove = (list: string[]) =>
        setAsk({
            title: `Move ${list.length === 1 ? list[0] : `${list.length} items`}`,
            label: 'Destination folder, from the root',
            initial: dir,
            submit: 'Move',
            run: (to) => join(to) !== dir && move(dir, list, join(to)),
        });
    const askDelete = (list: string[]) => {
        const name = list.length === 1 ? list[0] : `delete ${list.length} items`;
        confirmDialog({
            title: `Delete ${list.length === 1 ? list[0] : `${list.length} items`}?`,
            message: config.bin
                ? `Deleted items can be recovered from the trash bin for ${config.bin_days} ${config.bin_days === 1 ? 'day' : 'days'}, if this node supports it. Some file types are deleted at once.`
                : 'This cannot be undone. Folders are deleted with everything inside them.',
            confirm: 'Delete',
            danger: true,
            type: name,
        }).then((ok) => ok && run(() => deleteFiles(uuid, dir, list)));
    };
    const askMode = (f: FileObject) =>
        setAsk({
            title: `Permissions of ${f.name}`,
            label: 'Mode, for example 644',
            initial: f.modeBits,
            submit: 'Save',
            run: (mode) => run(() => chmodFiles(uuid, dir, [{ file: f.name, mode }])),
        });

    const upload = (list: Upload[], folders: string[] = []) => {
        if (!canCreate || busy || (!list.length && !folders.length)) return;
        const root = dir;
        const total = list.reduce((n, u) => n + u.file.size, 0);
        run(async () => {
            let before = 0;
            let stopped = false;
            try {
                for (const folder of folders) {
                    const parts = folder.split('/');
                    const name = parts.pop()!;
                    await createDirectory(uuid, join(root, ...parts), name);
                }
                for (let i = 0; i < list.length && !stopped; i++) {
                    const { file, rel } = list[i];
                    const source = axios.CancelToken.source();
                    cancel.current = () => {
                        stopped = true;
                        source.cancel();
                    };
                    const show = (loaded: number) => setProgress({ done: i, total: list.length, name: rel, bytes: before + loaded, all: total });
                    show(0);
                    const url = await getFileUploadUrl(uuid);
                    if (stopped) break;
                    const body = new FormData();
                    body.append('files', file);
                    await axios.post(url, body, {
                        params: { directory: join(root, ...rel.split('/').slice(0, -1)) },
                        headers: { 'Content-Type': 'multipart/form-data' },
                        cancelToken: source.token,
                        onUploadProgress: (e: ProgressEvent) => show(Math.min(e.loaded, file.size)),
                    });
                    before += file.size;
                }
            } finally {
                setProgress(undefined);
            }
        });
    };

    const picked = (input: HTMLInputElement) => {
        upload(Array.from(input.files || []).map((file: any) => ({ file, rel: file.webkitRelativePath || file.name })));
        input.value = '';
    };

    const drop = (e: React.DragEvent) => {
        setDrag(false);
        if (!e.dataTransfer.types.includes('Files') || dragged.current) return;
        e.preventDefault();
        const plain = Array.from(e.dataTransfer.files).map((file) => ({ file, rel: file.name }));
        const entries = Array.from(e.dataTransfer.items)
            .map((i: any) => i.webkitGetAsEntry?.())
            .filter(Boolean);
        (async () => {
            if (!entries.length) return upload(plain);
            const out: Upload[] = [];
            const dirs: string[] = [];
            for (const entry of entries) await walk(entry, '', out, dirs);
            upload(out, dirs);
        })().catch(() => upload(plain));
    };

    const dropInto = (path: string) => ({
        onDragOver: (e: React.DragEvent) => {
            if (!dragged.current || dragged.current.includes(path.split('/').pop()!)) return;
            e.preventDefault();
            setDropOn(path);
        },
        onDragLeave: () => setDropOn(''),
        onDrop: (e: React.DragEvent) => {
            e.preventDefault();
            setDropOn('');
            if (dragged.current) move(dir, dragged.current, path);
            dragged.current = undefined;
        },
    });

    const showMenu = (e: React.MouseEvent, name?: string) => {
        e.preventDefault();
        e.stopPropagation();
        if (name && !sel.includes(name)) only(name);
        const r = e.currentTarget.getBoundingClientRect();
        setMenu({ x: e.clientX || r.right, y: e.clientY || r.bottom, row: !!name });
    };

    const menuItems = (): Item[] => {
        const list = selected.map((f) => f.name);
        const one = selected.length === 1 ? selected[0] : undefined;
        const pasteItem: Item = { label: 'Paste here', icon: faPaste, hint: 'Ctrl+V', disabled: !clip || clip.dir === dir, run: paste };
        const out: (Item | false | undefined)[] = !menu?.row
            ? [
                  canCreate && { label: 'New file', icon: faFileMedical, run: () => askNew(false) },
                  canCreate && { label: 'New folder', icon: faFolderPlus, run: () => askNew(true) },
                  canCreate && { label: 'Upload files', icon: faUpload, run: () => picker.current?.click() },
                  canCreate && { label: 'Upload folder', icon: faFolderOpen, run: () => folderPicker.current?.click() },
                  canCreate && { label: 'Upload from URL', icon: faLink, run: askUrl },
                  'sep',
                  canUpdate && pasteItem,
                  { label: 'Select all', icon: faCheck, hint: 'Ctrl+A', run: () => setSel(names) },
                  { label: 'Refresh', icon: faSyncAlt, run: () => void load() },
              ]
            : [
                  one && { label: one.isFile ? 'Open' : 'Open folder', icon: !one.isFile ? faFolderOpen : previewType(one.name) ? faEye : faPen, hint: 'Enter', run: () => open(one) },
                  one && one.isFile && canRead && previewType(one.name) && one.isEditable() && { label: 'Edit', icon: faPen, run: () => edit(one.name) },
                  one && one.isFile && canRead && { label: 'Download', icon: faDownload, run: () => void download(one.name) },
                  one && canUpdate && { label: 'Rename', icon: faPen, hint: 'F2', run: () => askRename(one.name) },
                  one && canUpdate && { label: 'Permissions', icon: faShieldAlt, run: () => askMode(one) },
                  'sep',
                  canUpdate && { label: 'Cut', icon: faCut, hint: 'Ctrl+X', run: () => setClip({ dir, names: list }) },
                  canUpdate && pasteItem,
                  one && one.isFile && canCreate && { label: 'Duplicate', icon: faClone, run: () => run(() => copyFile(uuid, join(dir, one.name))) },
                  canUpdate && { label: 'Move to…', icon: faFolderOpen, run: () => askMove(list) },
                  'sep',
                  canArchive && { label: 'Archive', icon: faFileArchive, run: () => archive(list) },
                  one && one.isArchiveType() && canCreate && { label: 'Extract', icon: faBoxOpen, run: () => extract(one.name) },
                  canArchive && canRead && { label: 'Download as archive', icon: faDownload, run: () => zipDownload(list) },
                  one && { label: 'Copy path', icon: faLink, run: () => void navigator.clipboard?.writeText(join(dir, one.name)) },
                  'sep',
                  canDelete && { label: 'Delete', icon: faTrashAlt, hint: 'Del', danger: true, run: () => askDelete(list) },
              ];
        return out.filter(Boolean) as Item[];
    };

    const onKey = (e: React.KeyboardEvent) => {
        if ((e.target as HTMLElement).closest('input, textarea, button, dialog, .ctx')) return;
        const mod = e.ctrlKey || e.metaKey;
        const one = selected.length === 1 ? selected[0] : undefined;
        if (mod && e.key === 'a') setSel(names);
        else if (mod && e.key === 'x' && canUpdate && sel.length) setClip({ dir, names: sel });
        else if (mod && e.key === 'v' && canUpdate) paste();
        else if (e.key === 'Escape') setSel([]);
        else if (e.key === 'Enter' && one) open(one);
        else if (e.key === 'F2' && one && canUpdate) askRename(one.name);
        else if (e.key === 'Delete' && sel.length && canDelete) askDelete(sel);
        else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && names.length) {
            const i = names.indexOf(sel[sel.length - 1]);
            const next = names[Math.max(0, Math.min(names.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1)))];
            only(next);
            document.getElementById(`fm-${names.indexOf(next)}`)?.scrollIntoView({ block: 'nearest' });
        } else return;
        e.preventDefault();
    };

    const sortButton = (key: SortKey, label: string) => (
        <button type={'button'} onClick={() => setSort((s) => ({ key, by: s.key === key ? (-s.by as 1 | -1) : 1 }))}>
            {label}
            {sort.key === key && <FontAwesomeIcon icon={sort.by === 1 ? faArrowUp : faArrowDown} />}
        </button>
    );
    const tool = (label: string, icon: any, click: () => void, danger?: boolean) => (
        <button type={'button'} className={'btn btn-ghost btn-sm'} disabled={busy} data-danger={danger || undefined} aria-label={label} onClick={click}>
            <FontAwesomeIcon icon={icon} /> <span className={'hidden md:inline'}>{label}</span>
        </button>
    );
    const crumbs = dir.split('/').filter(Boolean);
    const parent = join(...crumbs.slice(0, -1));
    const coarse = () => window.matchMedia('(pointer: coarse)').matches;

    return (
        <ServerContentBlock title={'File Manager'} showFlashKey={'files'}>
            <h1 className={'mb-8 break-words'}>File Manager</h1>
            {error && <p role={'alert'}>{error}</p>}
            <div
                className={'fm'}
                tabIndex={0}
                onKeyDown={onKey}
                onDragOver={(e) => {
                    if (!canCreate || dragged.current || !e.dataTransfer.types.includes('Files')) return;
                    e.preventDefault();
                    setDrag(true);
                }}
                onDragLeave={(e) => !e.currentTarget.contains(e.relatedTarget as Node) && setDrag(false)}
                onDrop={drop}
            >
                {drag && <div className={'fm-drop'}>Drop files or folders to upload to {dir}</div>}
                <div className={'fm-bar'}>
                    <nav aria-label={'Folder path'} className={'fm-path'}>
                        <span className={'text-mute'}>/home/container</span>
                        <span aria-hidden className={'text-mute'}>/</span>
                        <button type={'button'} className={'fm-crumb'} onClick={() => go('/')} {...dropInto('/')}>
                            <FontAwesomeIcon icon={faFolder} /> root
                        </button>
                        {crumbs.map((c, i) => {
                            const target = join(...crumbs.slice(0, i + 1));
                            return (
                                <span key={target} className={'inline-flex min-w-0 items-center'}>
                                    <span aria-hidden className={'text-mute'}>/</span>
                                    <button type={'button'} className={'fm-crumb'} onClick={() => go(target)} {...dropInto(target)}>
                                        {c}
                                    </button>
                                </span>
                            );
                        })}
                    </nav>
                    <label className={'fm-search mr-auto'}>
                        <span className={'sr-only'}>Filter this folder</span>
                        <FontAwesomeIcon icon={faSearch} />
                        <input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={'Filter…'} />
                    </label>
                    <div role={'toolbar'} aria-label={'File actions'} className={'flex flex-wrap items-center gap-1'}>
                        {canCreate && (
                            <>
                                {tool('New file', faFileMedical, () => askNew(false))}
                                {tool('New folder', faFolderPlus, () => askNew(true))}
                                {tool('Upload', faUpload, () => picker.current?.click())}
                                {tool('Upload folder', faFolderOpen, () => folderPicker.current?.click())}
                                {tool('Upload from URL', faLink, askUrl)}
                            </>
                        )}
                        {config.bin && (
                            <button type={'button'} className={'btn btn-ghost btn-sm'} aria-label={'Trash bin'} onClick={() => setTrash(true)}>
                                <FontAwesomeIcon icon={faTrashAlt} /> <span className={'hidden md:inline'}>Trash bin</span>
                            </button>
                        )}
                        <button type={'button'} className={'btn btn-ghost btn-sm'} aria-label={'Refresh'} onClick={() => load()}>
                            <FontAwesomeIcon icon={faSyncAlt} />
                        </button>
                        <input ref={picker} type={'file'} multiple hidden onChange={(e) => picked(e.currentTarget)} />
                        <input ref={folderPicker} type={'file'} multiple hidden {...({ webkitdirectory: '' } as any)} onChange={(e) => picked(e.currentTarget)} />
                    </div>
                </div>

                <div className={'fm-selbar'} role={'toolbar'} aria-label={'Selection actions'} data-empty={!selected.length}>
                    {!selected.length ? (
                        <span className={'text-xs text-mute'}>
                            {view.length} {view.length === 1 ? 'item' : 'items'} · click to select, double-click to open
                        </span>
                    ) : (
                        <>
                            <strong>{selected.length} selected</strong>
                            {canUpdate && tool('Cut', faCut, () => setClip({ dir, names: sel }))}
                            {canUpdate && tool('Move', faFolderOpen, () => askMove(sel))}
                            {canArchive && tool('Archive', faFileArchive, () => archive(sel))}
                            {canArchive && canRead && tool('Download', faDownload, () => zipDownload(sel))}
                            {canDelete && tool('Delete', faTrashAlt, () => askDelete(sel), true)}
                            <button type={'button'} className={'btn btn-ghost btn-sm ml-auto'} onClick={() => setSel([])}>
                                Clear
                            </button>
                        </>
                    )}
                </div>

                {clip && (
                    <div className={'fm-clip'}>
                        <span>
                            {clip.names.length} cut from {clip.dir}
                        </span>
                        <button type={'button'} className={'btn btn-sm ml-auto'} disabled={busy || clip.dir === dir} onClick={paste}>
                            Paste here
                        </button>
                        <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={() => setClip(undefined)}>
                            Cancel
                        </button>
                    </div>
                )}

                {progress && (
                    <div className={'fm-clip'} role={'status'} data-bare>
                        <span className={'min-w-0 flex-1 truncate'}>
                            Uploading {progress.done + 1} of {progress.total}: {progress.name}
                        </span>
                        <span className={'font-mono'}>{progress.all ? Math.round((progress.bytes / progress.all) * 100) : 0}%</span>
                        <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={() => cancel.current?.()}>
                            Cancel
                        </button>
                        <progress className={'fm-progress'} max={progress.all || 1} value={progress.bytes} />
                    </div>
                )}

                <div className={'fm-head'}>
                    <button type={'button'} className={'fm-check'} data-on={all} aria-label={all ? 'Deselect all' : 'Select all'} onClick={() => setSel(all ? [] : names)}>
                        {all && <FontAwesomeIcon icon={faCheck} />}
                    </button>
                    <span>{sortButton('name', 'Name')}</span>
                    <span className={'fm-size'}>{sortButton('size', 'Size')}</span>
                    <span className={'fm-date'}>{sortButton('modified', 'Modified')}</span>
                    <span />
                </div>

                <div role={'listbox'} aria-multiselectable aria-label={'Files'} className={'min-h-[14rem]'} onContextMenu={(e) => showMenu(e)}>
                    {dir !== '/' && (
                        <div className={'fm-row'} data-drop={dropOn === parent} onClick={() => go(parent)} {...dropInto(parent)}>
                            <span />
                            <span className={'fm-name text-mute'}>
                                <FontAwesomeIcon icon={faLevelUpAlt} fixedWidth /> <span>Up one folder</span>
                            </span>
                        </div>
                    )}
                    {!files ? (
                        <Spinner centered />
                    ) : !view.length ? (
                        <p className={'px-4 py-14 text-center text-mute'}>
                            {query ? 'Nothing here matches your filter.' : 'This folder is empty. Drop files here, or right-click for more options.'}
                        </p>
                    ) : (
                        view.map((f, i) => {
                            const on = sel.includes(f.name);
                            return (
                                <div
                                    key={f.key}
                                    id={`fm-${i}`}
                                    role={'option'}
                                    aria-selected={on}
                                    className={'fm-row'}
                                    data-type={f.isFile ? 'file' : 'dir'}
                                    data-cut={clip?.dir === dir && clip.names.includes(f.name)}
                                    data-drop={!f.isFile && dropOn === join(dir, f.name)}
                                    draggable={canUpdate}
                                    {...(f.isFile ? {} : dropInto(join(dir, f.name)))}
                                    onDragStart={(e) => {
                                        dragged.current = on ? sel : [f.name];
                                        if (!on) only(f.name);
                                        e.dataTransfer.setData('text/plain', dragged.current.join('\n'));
                                    }}
                                    onDragEnd={() => {
                                        dragged.current = undefined;
                                        setDropOn('');
                                    }}
                                    onClick={(e) => {
                                        if ((e.target as HTMLElement).closest('button')) return;
                                        if (e.shiftKey) range(f.name);
                                        else if (e.ctrlKey || e.metaKey) toggle(f.name);
                                        else if (coarse()) sel.length ? toggle(f.name) : open(f);
                                        else only(f.name);
                                    }}
                                    onDoubleClick={(e) => !(e.target as HTMLElement).closest('button') && !coarse() && open(f)}
                                    onContextMenu={(e) => showMenu(e, f.name)}
                                >
                                    <button type={'button'} className={'fm-check'} data-on={on} aria-label={`Select ${f.name}`} onClick={() => toggle(f.name)}>
                                        {on && <FontAwesomeIcon icon={faCheck} />}
                                    </button>
                                    <span className={'fm-name'}>
                                        <FontAwesomeIcon icon={lookFor(f).icon} style={{ color: lookFor(f).color }} fixedWidth />
                                        <span title={f.name}>{f.name}</span>
                                    </span>
                                    <span className={'fm-size'}>{f.isFile ? size(f.size) : ''}</span>
                                    <span className={'fm-date'}>{f.modifiedAt.toLocaleString()}</span>
                                    <button type={'button'} className={'fm-more'} aria-label={`Actions for ${f.name}`} aria-haspopup={'menu'} onClick={(e) => showMenu(e, f.name)}>
                                        <FontAwesomeIcon icon={faEllipsisV} />
                                    </button>
                                </div>
                            );
                        })
                    )}
                </div>

                <div className={'fm-foot'}>
                    <span>
                        {(files || []).filter((f) => !f.isFile).length} folders, {(files || []).filter((f) => f.isFile).length} files ·{' '}
                        {size((files || []).reduce((n, f) => n + (f.isFile ? f.size : 0), 0))}
                    </span>
                    <span className={'hidden sm:inline'}>Right-click for more · drag files in to upload · Ctrl/Shift to multi-select</span>
                </div>
            </div>
            {trash && (
                <Modal className={'bin-modal'} onClose={() => setTrash(false)}>
                    <TrashBin uuid={uuid} canRestore={canCreate} canDelete={canDelete} onRestored={load} onClose={() => setTrash(false)} />
                </Modal>
            )}
            {menu && <Menu x={menu.x} y={menu.y} items={menuItems()} onClose={() => setMenu(undefined)} />}
            {ask && <Prompt ask={ask} onClose={() => setAsk(undefined)} />}
            {preview &&
                (() => {
                    const list = view.filter((f) => f.isFile && previewType(f.name));
                    const at = list.findIndex((f) => f.name === preview.name);
                    const step = (by: number) => list.length > 1 && setPreview(list[(at + by + list.length) % list.length]);
                    return (
                        <Modal className={'fm-preview'} onClose={() => setPreview(undefined)}>
                            <div
                                onKeyDown={(e) => {
                                    if ((e.target as HTMLElement).closest('video, audio')) return;
                                    if (e.key === 'ArrowLeft') step(-1);
                                    if (e.key === 'ArrowRight') step(1);
                                }}
                            >
                                <h2 className={'flex items-center gap-2'}>
                                    <FontAwesomeIcon icon={lookFor(preview).icon} style={{ color: lookFor(preview).color }} />
                                    <span className={'min-w-0 truncate'}>{preview.name}</span>
                                    <span className={'ml-auto text-sm font-normal text-mute'}>{size(preview.size)}</span>
                                </h2>
                                <FilePreview key={preview.key} uuid={uuid} path={join(dir, preview.name)} name={preview.name} bytes={preview.size} />
                                <div className={'mt-4 flex flex-wrap justify-end gap-2'}>
                                    {list.length > 1 && (
                                        <div className={'mr-auto flex gap-2'}>
                                            <button type={'button'} className={'btn'} aria-label={'Previous file'} onClick={() => step(-1)}>
                                                <FontAwesomeIcon icon={faChevronLeft} />
                                            </button>
                                            <button type={'button'} className={'btn'} aria-label={'Next file'} onClick={() => step(1)}>
                                                <FontAwesomeIcon icon={faChevronRight} />
                                            </button>
                                        </div>
                                    )}
                                    <button type={'button'} className={'btn btn-ghost'} onClick={() => download(preview.name)}>
                                        <FontAwesomeIcon icon={faDownload} /> Download
                                    </button>
                                    <button type={'button'} className={'btn'} autoFocus onClick={() => setPreview(undefined)}>
                                        Close
                                    </button>
                                </div>
                            </div>
                        </Modal>
                    );
                })()}
        </ServerContentBlock>
    );
};
