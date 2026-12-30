import {
    faArchive, faBoxes, faClipboardList, faCoffee, faCog, faCube, faDatabase, faFile, faFileAlt, faFileArchive,
    faFileAudio, faFileCode, faFileCsv, faFileExcel, faFileImage, faFilePdf, faFilePowerpoint, faFileVideo, faFileWord,
    faFolder, faFont, faGlobeAmericas, faKey, faMap, faPuzzlePiece, faSlidersH, faTerminal, faUsers, IconDefinition,
} from '@fortawesome/free-solid-svg-icons';
import { FileObject } from '@/api/server/files/loadDirectory';

export type Kind = 'image' | 'pdf' | 'video' | 'audio';

// Extension to the MIME type the browser needs to render it.
const PREVIEW: Record<string, [Kind, string]> = {
    png: ['image', 'image/png'], jpg: ['image', 'image/jpeg'], jpeg: ['image', 'image/jpeg'], gif: ['image', 'image/gif'],
    webp: ['image', 'image/webp'], bmp: ['image', 'image/bmp'], ico: ['image', 'image/x-icon'], avif: ['image', 'image/avif'],
    svg: ['image', 'image/svg+xml'], pdf: ['pdf', 'application/pdf'],
    mp4: ['video', 'video/mp4'], m4v: ['video', 'video/mp4'], webm: ['video', 'video/webm'], ogv: ['video', 'video/ogg'],
    mov: ['video', 'video/quicktime'],
    mp3: ['audio', 'audio/mpeg'], wav: ['audio', 'audio/wav'], ogg: ['audio', 'audio/ogg'], oga: ['audio', 'audio/ogg'],
    opus: ['audio', 'audio/ogg'], flac: ['audio', 'audio/flac'], m4a: ['audio', 'audio/mp4'], aac: ['audio', 'audio/aac'],
};

const ext = (name: string) => (name.includes('.') ? name.split('.').pop()!.toLowerCase() : '');

export const previewType = (name: string) => PREVIEW[ext(name)];

type Look = [IconDefinition, string];

const group = (look: Look, keys: string): Record<string, Look> =>
    keys.split(' ').reduce((all, key) => ({ ...all, [key]: look }), {} as Record<string, Look>);

const FOLDERS: Record<string, Look> = {
    ...group([faPuzzlePiece, '#c084fc'], 'plugins addons extensions'),
    ...group([faCube, '#fb923c'], 'mods coremods modpacks resourcepacks datapacks'),
    ...group([faGlobeAmericas, '#4ade80'], 'world world_nether world_the_end worlds dimensions'),
    ...group([faMap, '#4ade80'], 'region entities poi maps'),
    ...group([faSlidersH, '#60a5fa'], 'config configs defaultconfigs serverconfig settings'),
    ...group([faClipboardList, '#fbbf24'], 'logs crash-reports debug'),
    ...group([faUsers, '#f472b6'], 'playerdata players stats advancements userdata'),
    ...group([faBoxes, '#a1a1aa'], 'libraries lib versions bundler node_modules vendor cache .cache'),
    ...group([faArchive, '#fbbf24'], 'backups backup'),
    ...group([faCoffee, '#fb923c'], 'java jre jdk'),
    ...group([faTerminal, '#a1a1aa'], 'scripts bin'),
    ...group([faDatabase, '#2dd4bf'], 'data database db'),
    ...group([faFileImage, '#f472b6'], 'images img textures icons assets'),
};

const FILES: Record<string, Look> = {
    ...group([faFileImage, '#f472b6'], 'png jpg jpeg gif webp bmp ico avif svg'),
    ...group([faFilePdf, '#f87171'], 'pdf'),
    ...group([faFileVideo, '#c084fc'], 'mp4 m4v webm ogv mov mkv avi'),
    ...group([faFileAudio, '#2dd4bf'], 'mp3 wav ogg oga opus flac m4a aac nbs'),
    ...group([faFileArchive, '#fbbf24'], 'zip tar gz tgz bz2 xz rar 7z zst mcpack mcworld'),
    ...group([faCoffee, '#fb923c'], 'jar class java'),
    ...group([faSlidersH, '#60a5fa'], 'yml yaml toml properties ini conf cfg'),
    ...group([faFileCode, '#60a5fa'], 'json json5 js ts jsx tsx py lua sk php html css xml kt go rs c cpp h mcfunction snbt'),
    ...group([faTerminal, '#4ade80'], 'sh bash bat cmd ps1'),
    ...group([faDatabase, '#2dd4bf'], 'db sqlite sqlite3 sql mv dat dat_old nbt'),
    ...group([faMap, '#4ade80'], 'mca mcr schem schematic litematic'),
    ...group([faClipboardList, '#a1a1aa'], 'log'),
    ...group([faFileAlt, '#d4d4d8'], 'txt md rtf'),
    ...group([faFileCsv, '#4ade80'], 'csv tsv'),
    ...group([faFileWord, '#60a5fa'], 'doc docx odt'),
    ...group([faFileExcel, '#4ade80'], 'xls xlsx ods'),
    ...group([faFilePowerpoint, '#fb923c'], 'ppt pptx odp'),
    ...group([faFont, '#d4d4d8'], 'ttf otf woff woff2'),
    ...group([faKey, '#fbbf24'], 'key pem crt cer env secret'),
    ...group([faCog, '#a1a1aa'], 'lock pid'),
};

export const lookFor = (f: FileObject): { icon: IconDefinition; color: string } => {
    const name = f.name.toLowerCase();
    const found = f.isFile ? FILES[ext(name)] : FOLDERS[name];
    const [icon, color] = found || (f.isFile ? [faFile, '#a1a1aa'] : [faFolder, '#93c5fd']);
    return { icon, color };
};
