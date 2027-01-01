// Downloads a static nginx build for --no-root installs.
import { chmodSync, copyFileSync } from 'node:fs';
import { NginxBinary } from 'nginx-binaries';

const file = await NginxBinary.download({ version: '^1.26.0' });
copyFileSync(file, process.argv[2]);
chmodSync(process.argv[2], 0o755);
