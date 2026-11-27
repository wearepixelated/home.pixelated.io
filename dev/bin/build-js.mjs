// Minify dev/assets/scripts/*.script.js into public/assets/scripts/site.min.js with terser.
// Run once ( yarn build:js ) or on every save ( yarn watch:js, Node's own --watch-path restarts it ). No extra packages.
import { execFileSync } from 'node:child_process';
import { readdirSync } from 'node:fs';

const dir = 'dev/assets/scripts';
const files = readdirSync(dir).filter((f) => f.endsWith('.script.js')).sort().map((f) => `${dir}/${f}`);

try {
    execFileSync('node_modules/.bin/terser', [...files, '--compress', '--mangle', '-o', 'public/assets/scripts/site.min.js'], { stdio: 'inherit' });
    console.log(`site.min.js built from ${files.length} files at ${new Date().toLocaleTimeString()}`);
} catch (error) {
    console.error('terser failed, site.min.js left as it was');
}
