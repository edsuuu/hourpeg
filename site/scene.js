// O painel: um dia de trabalho com um furo a cada 5 minutos. Uma unidade da cena é um furo.
import * as THREE from './assets/three.module.min.js';
import { DAY, OPENS, booking, choose, freeTimes, minutes, reserve } from './booking.js';
import { GLYPHS } from './glyphs.js';

const COLORS = { panel: 0x7d0c25, wall: 0x560a1b, closed: 0x2e030d, blush: 0xffc9c4, mine: 0xff7a12, rival: 0x86c8f2, ink: 0x3a0512, steel: 0xd9d6d6 };
// No instante da recusa a placa inteira vira azul.
const NIGHT = { panel: 0x0c3f8f, hole: 0x0c3f8f, wall: 0x072a63, closed: 0x04183a };
const CAP = { width: 2.6, height: 1.3 };
const PIN = { radius: 0.21, length: 1.7 };
const LAYOUTS = {
    wide: { board: [-78, -66, 78, 45], word: [['hourpeg', 14]], size: [124, 'hourpeg'], thick: 1, holes: [-75, 6, 75, 39], pitch: 3, tracks: [-20.5, -32.5], start: 0 },
    // Em pé cabem quatro horas do dia, em pinos grandes; a placa continua para a direita.
    tall: { board: [-41, -112, 105, 50], word: [['hour', 30], ['peg', 16.5]], size: [40, 'hour'], thick: 0.7, holes: [-40, 10, 102, 46], pitch: 2, tracks: [-28, -38.5], start: 40 },
};
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
// Aparelho de toque: menos amostras de sombra e de desfoque, para não esquentar nem engasgar.
const isTouch = matchMedia('(pointer: coarse)').matches;
const SAMPLES = isTouch ? { blockers: 9, light: 14, lens: 18, shadow: 1024, edges: 2, ratio: 1.25 } : { blockers: 16, light: 26, lens: 36, shadow: 2048, edges: 4, ratio: 1.5 };
const canvas = document.querySelector('.stage');
const sections = [...document.querySelectorAll('[data-shot]')];
const clamp = THREE.MathUtils.clamp;
const lerp = THREE.MathUtils.lerp;
const smooth = (value) => value * value * (3 - 2 * value);
const holeX = (time) => (minutes(time) - OPENS) / 5 - 60;

/* Sombra de luz grande: dura onde o objeto encosta, macia onde ele se afasta. */
THREE.ShaderChunk.shadowmap_pars_fragment = THREE.ShaderChunk.shadowmap_pars_fragment
    .replace('float getShadow(', `
        float softShadow( sampler2D map, vec2 mapSize, float spread, vec3 coord ) {
            float turn = 6.2832 * fract( 52.9829 * fract( dot( gl_FragCoord.xy, vec2( 0.06711, 0.00584 ) ) ) );
            float reach = spread * 0.075;
            float blockers = 0.0;
            float depths = 0.0;
            for ( int i = 0; i < ${SAMPLES.blockers}; i ++ ) {
                float angle = float( i ) * 2.39996 + turn;
                float depth = unpackRGBAToDepth( texture2D( map, coord.xy + vec2( cos( angle ), sin( angle ) ) * sqrt( ( float( i ) + 0.5 ) / ${SAMPLES.blockers}.0 ) * reach ) );
                float blocks = step( depth, coord.z );
                blockers += blocks;
                depths += depth * blocks;
            }
            float pool = mix( 0.12, 1.0, 1.0 - smoothstep( 0.06, 0.5, distance( coord.xy, vec2( 0.47, 0.53 ) ) ) );
            if ( blockers < 0.5 ) return pool;
            float radius = clamp( ( coord.z - depths / blockers ) * spread, 1.2 / mapSize.x, reach );
            float light = 0.0;
            for ( int i = 0; i < ${SAMPLES.light}; i ++ ) {
                float angle = float( i ) * 2.39996 + turn;
                light += texture2DCompare( map, coord.xy + vec2( cos( angle ), sin( angle ) ) * sqrt( ( float( i ) + 0.5 ) / ${SAMPLES.light}.0 ) * radius, coord.z );
            }
            return pool * light / ${SAMPLES.light}.0;
        }
        float getShadow(`)
    .replace('shadow = texture2DCompare( shadowMap, shadowCoord.xy, shadowCoord.z );', 'shadow = softShadow( shadowMap, shadowMapSize, shadowRadius, shadowCoord.xyz );')
    // Fora do quadro da luz fica a penumbra, não o sol.
    .replace('if ( frustumTest ) {', 'if ( ! frustumTest ) shadow = 0.12;\nif ( frustumTest ) {');

// As caixas de luz são para o reflexo; na luz difusa elas deixariam a sala clara e as sombras sem peso.
THREE.ShaderChunk.lights_fragment_maps += '\n#if defined( RE_IndirectDiffuse ) && defined( USE_ENVMAP )\niblIrradiance *= 0.34;\n#endif\n';

const renderer = new THREE.WebGLRenderer({ canvas, antialias: false, powerPreference: 'high-performance' });
// Sem placa de vídeo, quem desenha é o processador: a cena pede menos dele.
const isSoftware = /swiftshader|llvmpipe|software|basic render/i.test(renderer.getContext().getParameter(renderer.getContext().getExtension('WEBGL_debug_renderer_info')?.UNMASKED_RENDERER_WEBGL ?? 7937));
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.BasicShadowMap;
renderer.toneMapping = THREE.NeutralToneMapping;
renderer.toneMappingExposure = 1;
renderer.setClearColor(COLORS.wall);

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(26, 1, 1, 1600);
const key = new THREE.DirectionalLight(0xffe6d6, 5);
const LIGHT = new THREE.Vector3(-0.62, 0.6, 0.72).normalize();
key.castShadow = true;
key.shadow.mapSize.set(SAMPLES.shadow, SAMPLES.shadow);
key.shadow.bias = -0.0006;
key.shadow.normalBias = 0.05;
scene.add(key, key.target);

/* O estúdio que aparece refletido na laca: sala escura, luz devolvida pela placa e caixas de luz compridas. */
function studio() {
    const room = new THREE.Scene();
    const shell = new THREE.SphereGeometry(60, 32, 24);
    shell.setAttribute('color', new THREE.BufferAttribute(new Float32Array(Array.from({ length: shell.attributes.position.count }, (_, index) => {
        const height = shell.attributes.position.getZ(index) / 60;

        return height < -0.25 ? [0.34, 0.06, 0.09] : [0.24, 0.2, 0.2];
    }).flat()), 3));
    room.add(new THREE.Mesh(shell, new THREE.MeshBasicMaterial({ vertexColors: true, side: THREE.BackSide })));
    // Posição, tamanho, giro e força de cada caixa.
    for (const [x, y, z, width, height, turn, power] of [[-8, 15, 26, 3.4, 46, -0.42, 34], [-1, 17, 25, 0.7, 46, -0.42, 26], [15, 13, 23, 1.6, 40, -0.42, 22], [-28, 4, 5, 7, 12, 0, 16], [28, -2, 4, 3, 14, 0, 14], [4, -28, 5, 26, 4, 0, 7]]) {
        const box = new THREE.Mesh(new THREE.PlaneGeometry(width, height), new THREE.MeshBasicMaterial({ color: new THREE.Color().setScalar(power), side: THREE.DoubleSide }));
        box.position.set(x, y, z);
        box.lookAt(0, 0, 0);
        box.rotateZ(turn);
        room.add(box);
    }
    const generator = new THREE.PMREMGenerator(renderer);
    const { texture } = generator.fromScene(room, 0.012, 0.1, 100);
    generator.dispose();

    return texture;
}
const reflections = studio();

const lacquer = (color, options = {}) => new THREE.MeshPhysicalMaterial({ color, roughness: 0.42, clearcoat: 1, clearcoatRoughness: 0.045, ...options });
const REFLECTS = { mine: 0.5, panel: 0.5, hole: 0.4, wall: 0.3, closed: 0.3, steel: 1.1, print: 0.4, ink: 0.1 };
const materials = Object.fromEntries(Object.entries({
    // Brilho na cor da placa: branco, ele virava um clarão cinza por cima do vinho.
    panel: new THREE.MeshPhysicalMaterial({ color: COLORS.panel, roughness: 0.55, specularIntensity: 0.7, specularColor: COLORS.panel }),
    wall: new THREE.MeshStandardMaterial({ color: COLORS.wall, roughness: 0.95 }),
    closed: new THREE.MeshStandardMaterial({ color: COLORS.closed, roughness: 0.7 }),
    blush: lacquer(COLORS.blush),
    mine: lacquer(COLORS.mine, { clearcoat: 0.7 }),
    rival: lacquer(COLORS.rival),
    print: new THREE.MeshStandardMaterial({ color: COLORS.blush, roughness: 0.7 }),
    ink: new THREE.MeshStandardMaterial({ color: COLORS.ink, roughness: 0.85 }),
    steel: new THREE.MeshStandardMaterial({ color: COLORS.steel, roughness: 0.24, metalness: 1 }),
    hole: new THREE.MeshPhysicalMaterial({ color: COLORS.panel, roughness: 0.5, clearcoat: 0.5, clearcoatRoughness: 0.2, vertexColors: true, side: THREE.DoubleSide }),
}).map(([name, material]) => [name, Object.assign(material, { envMap: reflections, envMapIntensity: REFLECTS[name] ?? 0.9 })]));

const DAYLIGHT = Object.fromEntries(Object.keys(NIGHT).map((name) => [name, materials[name].color.clone()]));
const night = Object.fromEntries(Object.entries(NIGHT).map(([name, color]) => [name, new THREE.Color(color)]));

function paint(tint) {
    for (const name of Object.keys(NIGHT)) materials[name].color.lerpColors(DAYLIGHT[name], night[name], tint);
    materials.panel.specularColor.copy(materials.panel.color).multiplyScalar(1.6);
}

const textWidth = (text) => [...text].reduce((total, letter) => total + GLYPHS[letter][0], 0);

function outline(letter) {
    const path = new THREE.ShapePath();
    for (const [, command, list] of GLYPHS[letter][1].matchAll(/([MLQ])([^MLQ]+)/g)) {
        const points = list.trim().split(' ').map(Number);
        if (command === 'M') path.moveTo(...points);
        if (command === 'L') path.lineTo(...points);
        if (command === 'Q') path.quadraticCurveTo(...points);
    }

    return path.toShapes();
}

function print(text, height, material) {
    const group = new THREE.Group();
    const scale = height / 710;
    let x = 0;
    for (const letter of text) {
        const glyph = new THREE.Mesh(new THREE.ShapeGeometry(outline(letter), 8), material);
        glyph.position.x = x;
        glyph.receiveShadow = true;
        group.add(glyph);
        x += GLYPHS[letter][0];
    }
    group.scale.set(scale, scale, 1);

    return group;
}

function roundedBar(length, width, height, bevel) {
    const radius = width / 2 - bevel;
    const half = length / 2 - bevel - radius;
    const shape = new THREE.Shape();
    shape.absarc(half, 0, radius, -Math.PI / 2, Math.PI / 2);
    shape.absarc(-half, 0, radius, Math.PI / 2, Math.PI * 1.5);

    return new THREE.ExtrudeGeometry(shape, { depth: height - bevel * 2, bevelThickness: bevel, bevelSize: bevel, bevelSegments: 7, curveSegments: 20 }).translate(0, 0, bevel);
}

/* Sombra de contato: a luz do ambiente não chega embaixo da peça. */
function contact(length) {
    const material = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        uniforms: { half_: { value: length / 2 - CAP.width / 2 }, power: { value: 0.6 }, spread: { value: 1 } },
        vertexShader: 'varying vec2 at; void main() { at = position.xy; gl_Position = projectionMatrix * modelViewMatrix * vec4( position, 1.0 ); }',
        fragmentShader: `varying vec2 at; uniform float half_; uniform float power; uniform float spread;
            void main() {
                float away = length( vec2( max( abs( at.x ) - half_, 0.0 ), at.y ) ) - ${(CAP.width / 2).toFixed(2)};
                gl_FragColor = vec4( 0.05, 0.0, 0.01, power * exp( - max( away + 0.12, 0.0 ) * 2.2 / spread ) );
            }`,
    });
    const mesh = new THREE.Mesh(new THREE.PlaneGeometry(length + 8, CAP.width + 8), material);
    mesh.position.z = 0.015;

    return mesh;
}

function makePeg({ length, material, text }) {
    const peg = new THREE.Group();
    const body = new THREE.Group();
    const cap = new THREE.Mesh(roundedBar(length - 0.16, CAP.width, CAP.height, 0.34), material);
    cap.castShadow = cap.receiveShadow = true;
    const height = text ? Math.min(1.3, (length - 1.9) / (textWidth(text) / 710)) : 0;
    const label = text ? print(text, height, materials.ink) : new THREE.Group();
    label.position.set(-textWidth(text ?? '') * height / 1420, -height / 2, CAP.height + 0.012);
    const pins = new THREE.InstancedMesh(new THREE.CapsuleGeometry(PIN.radius, PIN.length, 6, 18).rotateX(Math.PI / 2), materials.steel, length);
    const matrix = new THREE.Matrix4();
    for (let index = 0; index < length; index++) pins.setMatrixAt(index, matrix.makeTranslation(index - length / 2 + 0.5, 0, PIN.radius - PIN.length / 2));
    pins.castShadow = pins.receiveShadow = true;
    body.add(cap, label, pins);
    const shade = contact(length);
    peg.add(body, shade);
    peg.userData = { body, shade, length };

    return peg;
}

/* A onda que a batida espalha na placa, no contorno do pino. */
const ring = new THREE.Mesh(new THREE.PlaneGeometry(90, 90), new THREE.ShaderMaterial({
    transparent: true,
    depthWrite: false,
    uniforms: { half_: { value: 0 }, reach: { value: 0 }, power: { value: 0 }, tone: { value: new THREE.Color() } },
    vertexShader: 'varying vec2 at; void main() { at = position.xy; gl_Position = projectionMatrix * modelViewMatrix * vec4( position, 1.0 ); }',
    fragmentShader: `varying vec2 at; uniform float half_; uniform float reach; uniform float power; uniform vec3 tone;
        void main() {
            float away = length( vec2( max( abs( at.x ) - half_, 0.0 ), at.y ) ) - ${(CAP.width / 2).toFixed(2)} - reach;
            gl_FragColor = vec4( tone, power * ( smoothstep( 2.6, 0.0, abs( away ) ) * 0.75 + smoothstep( 3.0, -reach, away ) * 0.07 ) );
        }`,
}));
ring.visible = false;

function lift(peg, z) {
    const { body, shade } = peg.userData;
    body.position.z = z;
    shade.material.uniforms.power.value = 0.62 * Math.exp(-Math.max(z, 0) / 3);
    shade.material.uniforms.spread.value = 1 + Math.max(z, 0) * 0.5;
}

function addHoles(group, [left, bottom, right, top], pitch, radius, segments) {
    const columns = Math.round((right - left) / pitch);
    const rows = Math.round((top - bottom) / pitch);
    const rim = radius + 0.09;
    const cell = new THREE.Shape([[-1, -1], [1, -1], [1, 1], [-1, 1]].map(([x, y]) => new THREE.Vector2(x, y).multiplyScalar(pitch * 0.5005)));
    cell.holes.push(new THREE.Path().absarc(0, 0, rim, 0, Math.PI * 2, true));
    const profile = [[rim, 0], [radius + 0.03, -0.025], [radius, -0.09], [radius, -0.5], [radius, -2.4], [0, -2.4]];
    const well = new THREE.LatheGeometry(profile.map(([x, y]) => new THREE.Vector2(x, y)), segments).rotateX(Math.PI / 2);
    const shades = [1, 1, 0.5, 0.1, 0.02, 0.01];
    well.setAttribute('color', new THREE.BufferAttribute(new Float32Array(Array.from({ length: well.attributes.position.count }, (_, index) => Array(3).fill(shades[index % profile.length])).flat()), 3));
    const cells = new THREE.InstancedMesh(new THREE.ShapeGeometry(cell, segments / 4), materials.panel, columns * rows);
    const wells = new THREE.InstancedMesh(well, materials.hole, columns * rows);
    const matrix = new THREE.Matrix4();
    const centers = [];
    for (let index = 0; index < columns * rows; index++) {
        const center = [left + (index % columns + 0.5) * pitch, bottom + (Math.floor(index / columns) + 0.5) * pitch];
        centers.push(center);
        matrix.makeTranslation(...center, 0);
        cells.setMatrixAt(index, matrix);
        wells.setMatrixAt(index, matrix);
    }
    cells.receiveShadow = wells.receiveShadow = true;
    group.add(cells, wells);

    return centers;
}

function addBoard(group, [left, bottom, right, top], openings) {
    const corner = 5;
    const shape = new THREE.Shape();
    shape.absarc(right - corner, top - corner, corner, 0, Math.PI / 2);
    shape.absarc(left + corner, top - corner, corner, Math.PI / 2, Math.PI);
    shape.absarc(left + corner, bottom + corner, corner, Math.PI, Math.PI * 1.5);
    shape.absarc(right - corner, bottom + corner, corner, Math.PI * 1.5, Math.PI * 2);
    const material = materials.panel.clone();
    // Mesma cor, não uma cópia: a placa inteira muda junto.
    Object.assign(material, { color: materials.panel.color, specularColor: materials.panel.specularColor });
    material.onBeforeCompile = (shader) => {
        shader.uniforms.openings = { value: openings.map((opening) => new THREE.Vector4(...opening)) };
        shader.vertexShader = shader.vertexShader.replace('#include <common>', '#include <common>\nvarying vec2 vBoard;').replace('#include <begin_vertex>', '#include <begin_vertex>\nvBoard = position.xy;');
        shader.fragmentShader = shader.fragmentShader.replace('#include <common>', `#include <common>\nvarying vec2 vBoard; uniform vec4 openings[ ${openings.length} ];`)
            .replace('#include <clipping_planes_fragment>', `#include <clipping_planes_fragment>
                for ( int i = 0; i < ${openings.length}; i ++ ) if ( all( greaterThan( vBoard, openings[ i ].xy + 0.08 ) ) && all( lessThan( vBoard, openings[ i ].zw - 0.08 ) ) ) discard;`);
    };
    const board = new THREE.Mesh(new THREE.ExtrudeGeometry(shape, { depth: 3, bevelThickness: 0.7, bevelSize: 0.7, bevelSegments: 5, curveSegments: 16 }).translate(0, 0, -3.7), material);
    board.receiveShadow = true;
    // Só esta caixa, mais funda, faz sombra na parede: a face da placa escureceria os furos.
    const blocker = new THREE.Mesh(new THREE.BoxGeometry(right - left, top - bottom, 0.6), new THREE.MeshBasicMaterial({ colorWrite: false, depthWrite: false }));
    blocker.position.set((left + right) / 2, (bottom + top) / 2, -3.4);
    blocker.castShadow = true;
    group.add(board, blocker);
}

function addWord(group, layout, centers) {
    const size = layout.size[0] / textWidth(layout.size[1]);
    const letters = [];
    const [left, bottom, right, top] = layout.holes;
    const shade = Object.assign(document.createElement('canvas'), { width: 2048, height: Math.round(2048 * (top - bottom) / (right - left)) });
    const context = shade.getContext('2d');
    const probe = document.createElement('canvas').getContext('2d');
    const zoom = shade.width / (right - left);
    context.fillRect(0, 0, shade.width, shade.height);
    for (const [text, baseline] of layout.word) {
        let x = -layout.size[0] / 2;
        for (const letter of text) {
            const path = new Path2D(GLYPHS[letter][1]);
            const mesh = new THREE.Mesh(new THREE.ExtrudeGeometry(outline(letter), { depth: 2.1 * layout.thick / size, bevelThickness: 0.5 * layout.thick / size, bevelSize: 0.5 * layout.thick / size, bevelOffset: -0.5 * layout.thick / size, bevelSegments: 6, curveSegments: 14 }), materials.blush);
            mesh.castShadow = mesh.receiveShadow = true;
            mesh.scale.setScalar(size);
            mesh.position.z = 0.5 * layout.thick;
            const inside = centers.filter(([holeAtX, holeAtY]) => [[0, 0], [0.8, 0], [-0.8, 0], [0, 0.8], [0, -0.8]].map((step) => step.map((side) => side * layout.thick)).every(([dx, dy]) => probe.isPointInPath(path, (holeAtX + dx - x) / size, (holeAtY + dy - baseline) / size)));
            const pins = new THREE.InstancedMesh(new THREE.CapsuleGeometry(0.46 * layout.thick, 2.4, 6, 18).rotateX(Math.PI / 2), materials.steel, inside.length);
            inside.forEach(([holeAtX, holeAtY], index) => pins.setMatrixAt(index, new THREE.Matrix4().makeTranslation(holeAtX - x, holeAtY - baseline, -0.8)));
            pins.castShadow = true;
            const piece = new THREE.Group();
            piece.add(mesh, pins);
            piece.position.set(x, baseline, 0);
            piece.userData.y = baseline;
            group.add(piece);
            letters.push(piece);
            context.setTransform(zoom * size, 0, 0, -zoom * size, (x - left) * zoom, (top - baseline) * zoom);
            context.shadowColor = 'white';
            context.fillStyle = 'white';
            for (const blur of [10, 34]) {
                context.shadowBlur = blur;
                context.fill(path);
            }
            x += GLYPHS[letter][0] * size;
        }
    }
    const plane = new THREE.Mesh(new THREE.PlaneGeometry(right - left, top - bottom), new THREE.MeshBasicMaterial({ color: 0x120003, alphaMap: new THREE.CanvasTexture(shade), transparent: true, opacity: 0, depthWrite: false }));
    plane.position.set((left + right) / 2, (bottom + top) / 2, 0.012);
    group.add(plane);

    return { letters, plane, shade: plane.material };
}

let world = null;

function build(name) {
    const layout = LAYOUTS[name];
    const group = new THREE.Group();
    const bands = layout.tracks.map((y) => [layout.start - 60, y - 0.5, layout.start + 60, y + 0.5]);
    addBoard(group, layout.board, [layout.holes, ...bands]);
    const word = addWord(group, layout, addHoles(group, layout.holes, layout.pitch, 0.173 * layout.pitch, 20));
    for (const band of bands) addHoles(group, band, 1, 0.27, 28);

    const pegs = [];
    Object.entries(DAY).forEach(([professional, bookings], row) => {
        const y = layout.tracks[row];
        const name = print(professional, 1.5, materials.print);
        name.position.set(layout.start - 59.6, y - 4, 0.02);
        group.add(name);
        for (const [from, to, kind] of bookings) {
            const length = holeX(to) - holeX(from);
            const x = layout.start + holeX(from) + length / 2;
            if (kind === 'closed') {
                const plate = new THREE.Mesh(roundedBar(length - 0.16, CAP.width, 0.4, 0.12), materials.closed);
                plate.position.set(x, y, 0);
                plate.castShadow = plate.receiveShadow = true;
                group.add(plate);
                continue;
            }
            const peg = makePeg({ length, material: materials.blush, text: from });
            peg.position.set(x, y, 0);
            peg.userData.y = y;
            peg.userData.isShown = professional === 'Lia Prado' && from === '09:00';
            group.add(peg);
            pegs.push(peg);
        }
    });
    for (let hour = 8; hour < 18; hour++) {
        const text = String(hour).padStart(2, '0');
        for (const y of layout.tracks) {
            const label = print(text, 1.8, materials.print);
            const x = layout.start + (hour - 8) * 12 - 60;
            label.position.set(x + 0.55, y + 3.3, 0.02);
            const mark = new THREE.Mesh(new THREE.PlaneGeometry(0.14, 3.6), materials.print);
            mark.position.set(x, y + 3.3, 0.02);
            mark.receiveShadow = true;
            group.add(label, mark);
        }
    }
    const wall = new THREE.Mesh(new THREE.PlaneGeometry(2400, 1800), materials.wall);
    wall.position.z = -16;
    wall.receiveShadow = true;
    group.add(wall);

    if (world) {
        scene.remove(world.group);
        world.group.remove(ring);
        world.group.traverse(({ geometry }) => geometry?.dispose());
    }
    group.add(ring);
    scene.add(group);
    world = { name, layout, group, word, pegs, shown: pegs.find((peg) => peg.userData.isShown), mine: null, rival: null };
    seatWord(1);
    syncBooking();
}

/* As letras e as reservas do dia entram uma a uma, com o peso de quem cai. */
const INTRO = 2.1;

function seatWord(progress) {
    const time = progress * INTRO;
    const drop = (start, fall, height, push = 0) => {
        const at = clamp((time - start) / fall, 0, 1);
        const back = clamp((time - start - fall) / 0.16, 0, 1);

        return at < 1 ? height * (1 - at * (push + (1 - push) * at)) : 0.28 * Math.sin(back * Math.PI) * (1 - back);
    };
    world.word.letters.forEach((piece, index) => {
        piece.position.z = drop(0.1 + index * 0.13, 0.5, 34);
        piece.rotation.x = -piece.position.z * 0.012;
    });
    world.word.shade.opacity = 0.62 * clamp((time - 0.9) / 0.5, 0, 1);
    world.pegs.forEach((peg, index) => {
        if (peg === world.shown) return;
        const start = 1 + index * 0.08;
        const z = drop(start, 0.4, 60, 0.5);
        peg.visible = time >= start;
        lift(peg, z);
        fromBelow(peg, z);
    });
}

/* Quem vem de longe entra por baixo do quadro, fora da faixa do texto. */
const fromBelow = (peg, z) => { peg.position.y = peg.userData.y - Math.max(z, 0) * 1.1; };

const tweens = new Set();
let shake = 0;

function animate(seconds, step) {
    if (reduced) return step(1);
    const tween = { starts: performance.now(), seconds, step };
    tweens.add(tween);
    wake();
}

/* A batida: a câmera treme, a onda corre pela placa e os pinos vizinhos pulam na ordem em que ela chega. */
function hit(power, { x, y }, material) {
    ring.position.set(x, y, 0.03);
    ring.material.uniforms.half_.value = booking.length / 10 - CAP.width / 2;
    ring.material.uniforms.tone.value.copy(material.color);
    animate(0.8, (at) => {
        shake = power * Math.sin(at * 44) * (1 - at) ** 3;
        ring.visible = at < 1;
        ring.material.uniforms.reach.value = 34 * (1 - (1 - at) ** 2.2);
        ring.material.uniforms.power.value = power * (1 - at) ** 1.6;
        for (const peg of world.pegs) {
            const away = Math.hypot(peg.position.x - x, peg.userData.y - y);
            const hop = 2.2 * power * Math.exp(-away * 0.045) * Math.sin(clamp(at * 3 - away * 0.045, 0, 1) * Math.PI);
            peg.userData.hop = hop;
            if (peg !== world.shown) lift(peg, hop);
        }
    });
}

/* A reserva de quem visita e a de Bruno, no mesmo lugar. */
const HOVER = 4.6;
const REST = CAP.height + PIN.length + 0.3;
const follow = { x: 0, y: 0 };
const seat = { x: 0, y: 0 };
let stage = '';

function spot(time) {
    return { x: world.layout.start + holeX(time) + booking.length / 10, y: world.layout.tracks[Object.keys(DAY).indexOf(booking.professional)] };
}

function pose(peg, z, tilt = 0) {
    lift(peg, z);
    peg.userData.body.rotation.set(tilt * 0.4, tilt * 0.8, -tilt * 0.9);
}

function syncBooking() {
    const length = booking.length / 5;
    if (world.mine?.userData.length !== length) {
        for (const peg of [world.mine, world.rival]) if (peg) world.group.remove(peg);
        world.mine = makePeg({ length, material: materials.mine, text: 'Você' });
        world.rival = makePeg({ length, material: materials.rival, text: 'Bruno' });
        world.group.add(world.mine, world.rival);
        world.rival.visible = false;
        stage = '';
    }
    if (booking.stage !== stage) {
        stage = booking.stage;
        MOVES[stage](world);
    }
    wake();
}

const arc = (at) => Math.sin(clamp(at, 0, 1) * Math.PI);
const MOVES = {
    choosing({ mine, rival }) {
        const from = mine.userData.body.position.z;
        animate(0.5, (at) => pose(mine, lerp(from, HOVER, 1 - (1 - at) ** 3)));
        if (!rival.visible) return;
        const low = rival.userData.body.position.z;
        animate(0.45, (at) => {
            pose(rival, low + at * at * 40, 0.08);
            rival.visible = at < 1;
        });
    },
    booked({ mine }) {
        animate(0.42, (at) => {
            pose(mine, at < 0.55 ? HOVER + 1.8 * Math.sin(at / 0.55 * Math.PI / 2) : (HOVER + 1.8) * (1 - ((at - 0.55) / 0.45) ** 2));
            if (at === 1 && !reduced) hit(0.5, spot(booking.time), materials.mine);
        });
    },
    // O pino de Bruno desce no mesmo lugar, bate no seu, pula duas vezes e fica por cima.
    refused({ mine, rival }) {
        pose(mine, 0);
        rival.position.copy(mine.position);
        rival.visible = true;
        let isHit = reduced;
        animate(1.5, (at) => {
            const time = at * 1.5;
            if (time < 0.36) return pose(rival, lerp(34, REST, (time / 0.36) ** 2));
            if (!isHit) hit(1, mine.position, materials.rival);
            isHit = true;
            if (time < 0.98) return pose(rival, REST + 6.4 * arc((time - 0.36) / 0.62), 0.08 + 0.3 * arc((time - 0.36) / 0.62));
            if (time < 1.3) return pose(rival, REST + 1.5 * arc((time - 0.98) / 0.32), 0.08 - 0.09 * arc((time - 0.98) / 0.32));
            pose(rival, REST + 0.25 * arc((time - 1.3) / 0.2), 0.08);
        });
    },
    settled({ mine, rival }) {
        pose(mine, 0);
        rival.visible = true;
        const from = rival.position.x;
        const { x, y } = spot(booking.rivalTime);
        animate(1, (at) => {
            const across = clamp(at / 0.62, 0, 1);
            rival.position.set(lerp(from, x, smooth(across)), y, 0);
            pose(rival, at < 0.62 ? lerp(REST, HOVER, across) + 5 * arc(across) : HOVER * (1 - ((at - 0.62) / 0.38) ** 2), 0.08 * (1 - across));
            if (at === 1 && !reduced) hit(0.5, { x, y }, materials.rival);
        });
    },
};

document.addEventListener('booking', syncBooking);

/* Onde a câmera para em cada seção. A largura é a do quadro, em furos; shift tira o assunto do centro. Com height, o
   quadro nunca mostra menos que essa altura: é o que mantém os pinos longe do texto em janela baixa ou estreita. */
const install = { wide: { at: [4, -9, 0], width: 220, pitch: 32, yaw: -32, shift: [0.29, 0], blur: 0, dim: 1, tint: 0 }, tall: { at: [2, -24, 0], width: 46, pitch: 42, yaw: -14, shift: [0, -0.3], blur: 0.3, dim: 1, tint: 0 } };
// A vista da reserva muda a cada passo, então é um objeto só, que anda até o passo da vez.
const moment = { at: [0, 0, 1], width: 48, pitch: 50, yaw: 9, shift: [0.04, -0.04], blur: 0.9, dim: 1, tint: 0, follows: true };
const MOMENTS = {
    wide: {
        choosing: { width: 50, pitch: 50, yaw: 9, shift: [0.04, -0.06], tint: 0 },
        booked: { width: 40, pitch: 44, yaw: 5, shift: [0, 0.04], tint: 0 },
        refused: { width: 31, pitch: 34, yaw: -9, shift: [0, 0.09], tint: 1 },
        settled: { width: 46, pitch: 48, yaw: 6, shift: [0, -0.02], tint: 0 },
    },
    tall: {
        choosing: { width: 18, pitch: 50, yaw: 12, shift: [0, -0.12], tint: 0 },
        booked: { width: 16, pitch: 44, yaw: 8, shift: [0, -0.12], tint: 0 },
        refused: { width: 13.5, pitch: 36, yaw: -10, shift: [0, -0.12], tint: 1 },
        settled: { width: 17, pitch: 50, yaw: 8, shift: [0, -0.1], tint: 0 },
    },
};
const SHOTS = {
    wide: {
        hero: { at: [0, -3.5, 0], width: 132, height: 74, pitch: 20, yaw: 0, shift: [0, 0], blur: 0.25, dim: 1, tint: 0 },
        minutes: { at: [-43.5, -20.5, 2], width: 40, height: 25, pitch: 52, yaw: -24, shift: [0.2, 0.22], blur: 1, dim: 1, tint: 0 },
        minutesIn: { at: [-43.5, -20.5, 1], width: 31, height: 19.4, pitch: 47, yaw: -14, shift: [0.17, 0.24], blur: 1, dim: 1, tint: 0 },
        booking: moment,
        proof: { at: [16, -20.5, 0], width: 48, pitch: 34, yaw: 12, shift: [0.1, 0.5], blur: 1.2, dim: 0.8, tint: 1 },
        agenda: { at: [16, -54, 0], width: 0, height: 27.5, pitch: 24, yaw: 8, shift: [0, 0], blur: 1, dim: 0.85, tint: 0 },
        agendaOut: { at: [30, -52, 0], width: 34, pitch: 20, yaw: 0, shift: [0, 0], blur: 1, dim: 0.85, tint: 0 },
        install: install.wide,
        installOut: install.wide,
    },
    tall: {
        hero: { at: [0, -2.5, 0], width: 44, height: 88, pitch: 14, yaw: 0, shift: [0, 0], blur: 0.2, dim: 1, tint: 0 },
        minutes: { at: [-3.5, -28, 2], width: 19, pitch: 58, yaw: -26, shift: [0.02, 0.17], blur: 1, dim: 1, tint: 0 },
        minutesIn: { at: [-3.5, -28, 1], width: 15, pitch: 52, yaw: -16, shift: [0, 0.15], blur: 1, dim: 1, tint: 0 },
        booking: moment,
        proof: { at: [56, -66, 0], width: 17, pitch: 24, yaw: 16, shift: [0, 0], blur: 1.2, dim: 0.85, tint: 1 },
        agenda: { at: [70, -70, 0], width: 17, pitch: 24, yaw: 8, shift: [0, 0], blur: 1, dim: 0.85, tint: 0 },
        agendaOut: { at: [70, -74, 0], width: 17, pitch: 24, yaw: 0, shift: [0, 0], blur: 1, dim: 0.85, tint: 0 },
        install: install.tall,
        installOut: { ...install.tall, shift: [...install.tall.shift] },
    },
};
for (const shots of Object.values(SHOTS)) shots.proofIn = { ...shots.proof, shift: [shots.proof.shift[0], shots.proof.shift[1] + 1] };
const names = sections.flatMap(({ dataset }) => dataset.shot.split(' '));
const BOOKING = names.indexOf('booking');
// Daqui em diante as telas do produto cobrem a cena, e o que muda por baixo não aparece.
const PATH = names.lastIndexOf('booking');
const AGENDA = names.indexOf('agenda');
const covers = [...document.querySelectorAll('[data-cover]')];
let stops = [];
let progress = null;
const pointer = { x: 0, y: 0, atX: 0, atY: 0 };
const view = { width: 1, height: 1, ratio: 1, scale: 1 };

function measure() {
    const last = document.documentElement.scrollHeight - innerHeight;
    stops = sections.flatMap((section) => {
        const top = section.getBoundingClientRect().top + scrollY;

        return section.dataset.shot.split(' ').map((_, index) => Math.min(top + index * Math.max(section.offsetHeight - innerHeight, 1), last));
    });
    // No celular o texto da instalação é mais alto que a tela: o painel sobe junto com ele.
    SHOTS.tall.installOut.shift[1] = SHOTS.tall.install.shift[1] - Math.max(sections.at(-1).offsetHeight / innerHeight - 1, 0);
}

function scrolled() {
    const index = Math.max(stops.findLastIndex((stop) => scrollY >= stop - 1), 0);
    if (index === stops.length - 1) return index;

    return index + clamp((scrollY - stops[index]) / Math.max(stops[index + 1] - stops[index], 1), 0, 1);
}

const goal = () => (reduced ? Math.round(scrolled()) : scrolled());

function aim() {
    const shots = SHOTS[world.name];
    const index = Math.min(Math.floor(progress), names.length - 1);
    const from = shots[names[index]];
    const to = shots[names[Math.min(index + 1, names.length - 1)]];
    // Até a lista da agenda sair da frente, o painel fica liso.
    // Os pinos da gravação sobem junto com o texto dela, na velocidade da rolagem.
    const part = names[index] === 'proofIn' ? progress - index : smooth(index === AGENDA + 1 ? clamp((progress - index - 0.45) / 0.55, 0, 1) : progress - index);
    const mix = (read) => lerp(read(from), read(to), part);
    const target = new THREE.Vector3(mix(({ at, follows }) => (follows ? follow.x : at[0])), mix(({ at, follows }) => (follows ? follow.y : at[1])), mix(({ at }) => at[2]));
    // Em pé e largo, como no tablet, o quadro abre na mesma proporção.
    const wider = world.name === 'tall' ? Math.max(camera.aspect * 2.17, 1) : 1;
    const width = mix((shot) => (shot.height ? Math.max(shot.width, shot.height * camera.aspect) : shot.width * wider));
    const pitch = THREE.MathUtils.degToRad(mix((shot) => shot.pitch) + pointer.atY * 2.2);
    const yaw = THREE.MathUtils.degToRad(mix((shot) => shot.yaw) + pointer.atX * 3);
    const distance = width / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * camera.aspect);
    const reach = distance * (1 + intro.zoom);
    camera.position.set(Math.sin(yaw) * Math.cos(pitch), -Math.sin(pitch), Math.cos(yaw) * Math.cos(pitch)).multiplyScalar(reach).add(target);
    camera.up.set(0, 1, 0);
    camera.lookAt(target);
    camera.position.y += shake;
    camera.near = distance * 0.2;
    camera.far = distance * 8;
    camera.setViewOffset(view.width, view.height, -mix(({ shift }) => shift[0]) * view.width, -mix(({ shift }) => shift[1]) * view.height, view.width, view.height);

    const cover = Math.max(width, width / camera.aspect) * 0.64 + 12;
    const away = Math.max(130, cover * 1.4);
    Object.assign(key.shadow.camera, { near: 1, far: away * 2, left: -cover, right: cover, top: cover, bottom: -cover });
    key.shadow.camera.updateProjectionMatrix();
    key.shadow.radius = away * 2 * 0.17 / (cover * 2);
    key.target.position.copy(target);
    key.position.copy(target).addScaledVector(LIGHT, away);

    lens.uniforms.focus.value = reach;
    lens.uniforms.near.value = camera.near;
    lens.uniforms.far.value = camera.far;
    lens.uniforms.blur.value = mix((shot) => shot.blur);
    lens.uniforms.dim.value = mix((shot) => shot.dim);

    paint(mix((shot) => shot.tint));
    // Longe do nome, as letras saem do quadro: rosa sobre rosa apagava o texto da página.
    const hasWord = progress < PATH + 0.4 || progress > AGENDA + 1.4;
    // Em pé o texto da seção seguinte fica onde estava o nome, então as letras saem por cima. Na vista larga, só
    // no desfecho e enquanto o quadro está mais aberto que na escolha (50): o nome cairia atrás do título.
    const isCrossing = world.name === 'tall' || booking.stage === 'settled' || moment.width > 51;
    const rise = isCrossing && progress < PATH ? smooth(clamp(progress * 1.6, 0, 1)) * 70 : 0;
    for (const piece of world.word.letters) piece.position.y = piece.userData.y + rise;
    for (const piece of [...world.word.letters, world.word.plane]) piece.visible = hasWord && rise < 70;

    // Seção dos 5 minutos: o pino desce com a rolagem.
    const scrub = clamp(progress - names.indexOf('minutes'), -1, 1);
    const height = scrub < 0 ? 7 - scrub * 60 : 7 * (1 - smooth(clamp(scrub / 0.72, 0, 1)));
    pose(world.shown, height || (world.shown.userData.hop ?? 0));
    fromBelow(world.shown, height - 7);
    world.shown.visible = height < 26;
    if (booking.stage === 'choosing' && tweens.size === 0) pose(world.mine, HOVER + Math.max(BOOKING - progress, 0) * 34);
    world.mine.visible = booking.stage !== 'choosing' || progress > BOOKING - 0.85 && progress < PATH + 0.4;
    if (booking.stage === 'choosing') world.mine.position.y -= Math.max(BOOKING - progress, 0) * 37;
}

/* O texto de uma parada some enquanto a câmera viaja, para não passar por cima das peças. */
function fadeTexts() {
    let index = 0;
    const at = reduced ? scrolled() : progress;
    for (const section of sections) {
        const count = section.dataset.shot.split(' ').length;
        const away = Math.max(index - at, at - (index + count - 1), 0);
        const isList = section.matches('.agenda') && at > index;
        section.style.setProperty('--near', (reduced ? Number(away < (section.matches('.minutes, .booking') ? 0.15 : 0.5)) : clamp(section.matches('.minutes, .booking, .install') ? 1.15 - away * 4.5 : isList ? 3.4 - away * 5 : 1.4 - away * 3, 0, 1)).toFixed(3));
        index += count;
    }
}

/* A lente: desfoque pela distância, tom e grão fino num passe só. */
const target = new THREE.WebGLRenderTarget(1, 1, { type: THREE.HalfFloatType, samples: SAMPLES.edges, depthTexture: new THREE.DepthTexture(1, 1) });
const lens = new THREE.ShaderMaterial({
    depthTest: false,
    uniforms: { image: { value: target.texture }, depths: { value: target.depthTexture }, size: { value: new THREE.Vector2() }, focus: { value: 1 }, near: { value: 1 }, far: { value: 2 }, blur: { value: 0 }, dim: { value: 1 } },
    vertexShader: 'varying vec2 at; void main() { at = uv; gl_Position = vec4( position.xy, 0.0, 1.0 ); }',
    fragmentShader: `
        varying vec2 at;
        uniform sampler2D image; uniform sampler2D depths; uniform vec2 size; uniform float focus; uniform float near; uniform float far; uniform float blur; uniform float dim;
        float away( vec2 uv ) { float z = texture2D( depths, uv ).x; return near * far / ( far - z * ( far - near ) ); }
        float circle( float distance ) { return clamp( abs( distance - focus ) / distance * blur * size.y * 0.05 - size.y * 0.0016, 0.0, size.y * 0.013 ); }
        void main() {
            float here = away( at );
            float own = circle( here );
            float noise = fract( 52.9829 * fract( dot( gl_FragCoord.xy, vec2( 0.06711, 0.00584 ) ) ) );
            vec3 color = min( texture2D( image, at ).rgb, 6.0 );
            float total = 1.0;
            // O raio da busca é o do maior desfoque por perto: área nítida sai limpa e barata.
            float widest = own;
            for ( int i = 0; i < 8; i ++ ) {
                vec2 uv = at + vec2( cos( float( i ) * 0.7854 ), sin( float( i ) * 0.7854 ) ) * size.y * ( i % 2 == 0 ? 0.012 : 0.006 ) / size;
                float there = away( uv );
                if ( there < here ) widest = max( widest, circle( there ) );
            }
            if ( widest > 0.6 ) {
                for ( int i = 1; i <= ${SAMPLES.lens}; i ++ ) {
                    float reach = sqrt( float( i ) / ${SAMPLES.lens}.0 ) * widest;
                    float angle = float( i ) * 2.39996 + noise * 6.2832;
                    vec2 uv = at + vec2( cos( angle ), sin( angle ) ) * reach / size;
                    float there = away( uv );
                    float spread = circle( there );
                    if ( there > here ) spread = min( spread, own * 2.0 );
                    color += mix( color / total, min( texture2D( image, uv ).rgb, 6.0 ), smoothstep( reach - 0.7, reach + 0.7, spread ) );
                    total += 1.0;
                }
            }
            color /= total;
            vec2 middle = at - 0.5;
            color *= dim * ( 1.0 - dot( middle, middle ) * 0.7 );
            gl_FragColor = vec4( color, 1.0 );
            #include <tonemapping_fragment>
            #include <colorspace_fragment>
            gl_FragColor.rgb += ( noise - 0.5 ) * 0.012;
        }`,
});
const screen = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), lens);
screen.frustumCulled = false;
const flat = new THREE.Camera();

function resize() {
    view.width = innerWidth;
    view.height = canvas.clientHeight;
    view.ratio = isSoftware ? 1 : Math.min(devicePixelRatio, SAMPLES.ratio);
    camera.aspect = view.width / view.height;
    renderer.setPixelRatio(view.ratio);
    renderer.setSize(view.width, view.height, false);
    scaleTo(view.scale);
    const name = camera.aspect < 1 ? 'tall' : 'wide';
    if (world?.name !== name) build(name);
    measure();
    wake();
}

function scaleTo(scale) {
    const [width, height] = [view.width, view.height].map((side) => Math.round(side * view.ratio * scale));
    if (width === target.width && height === target.height) return;
    view.scale = scale;
    target.setSize(width, height);
    lens.uniforms.size.value.set(target.width, target.height);
}

const intro = { zoom: 0 };
let running = false;
let last = 0;
let slow = 0;

function wake() {
    if (running || document.hidden || progress === null) return;
    running = true;
    last = 0;
    canvas.toggleAttribute('data-moving', true);
    requestAnimationFrame(tick);
}

function tick(now) {
    const delta = last ? Math.max(now - last, 0) / 1000 : 1 / 60;
    last = now;
    for (const tween of tweens) {
        const at = clamp((now - tween.starts) / 1000 / tween.seconds, 0, 1);
        if (at === 1) tweens.delete(tween);
        tween.step(at);
    }
    let moves = tweens.size > 0;
    const near = (value, wanted, speed) => {
        if (reduced || Math.abs(wanted - value) < (isSoftware ? 0.004 : 0.0006)) return wanted;
        moves = true;

        return wanted + (value - wanted) * Math.exp(-delta * speed * (isSoftware ? 2.5 : 1));
    };
    progress = near(progress, goal(), 6);
    pointer.atX = near(pointer.atX, pointer.x, 4);
    pointer.atY = near(pointer.atY, pointer.y, 4);
    const spots = spot(booking.preview ?? booking.time);
    const goals = MOMENTS[world.name][booking.stage];
    // No desfecho cabem os dois: o quadro abre até o pino que Bruno escolheu.
    const rivalX = booking.stage === 'settled' ? spot(booking.rivalTime).x : spots.x;
    const gap = Math.abs(rivalX - spots.x);
    follow.x = near(follow.x, (spot(booking.time).x + rivalX) / 2, 5);
    follow.y = near(follow.y, spots.y, 5);
    for (const name of ['pitch', 'yaw', 'tint']) moment[name] = near(moment[name], goals[name], 8);
    moment.width = near(moment.width, Math.max(goals.width, gap ? gap + booking.length / 5 + 5 : 0), 8);
    moment.shift = moment.shift.map((value, index) => near(value, goals.shift[index], 8));
    seat.x = near(seat.x, spots.x, 14);
    seat.y = near(seat.y, spots.y, 14);
    world.mine.position.set(seat.x, seat.y, 0);
    if (booking.stage === 'refused') world.rival.position.copy(world.mine.position);
    if (booking.stage === 'settled' && tweens.size === 0) world.rival.position.set(rivalX, spots.y, 0);

    // Em máquina lenta a cena perde definição só enquanto anda. Parada, o último quadro sai inteiro.
    slow = moves && delta > 0.034 ? slow + 1 : Math.max(slow - 0.2, 0);
    const best = isSoftware ? Math.min(1, Math.sqrt(1.3e6 / (view.width * view.height))) : 1;
    if (moves && isSoftware) scaleTo(best / 2);
    if (moves && view.scale > 0.5 && slow > 6) {
        scaleTo(view.scale - 0.25);
        slow = 0;
    }
    if (!moves) scaleTo(best);

    fadeTexts();
    // Coberta por uma seção opaca, a cena troca de vista sem desenhar nada.
    if (covers.some((cover) => { const { top, bottom } = cover.getBoundingClientRect(); return top <= 0 && bottom >= view.height; })) {
        progress = goal();
        moves = tweens.size > 0;
        running = moves && !document.hidden;
        canvas.toggleAttribute('data-moving', running);
        if (running) requestAnimationFrame(tick);
        return;
    }
    aim();
    renderer.setRenderTarget(target);
    renderer.render(scene, camera);
    renderer.setRenderTarget(null);
    renderer.render(screen, flat);
    running = moves && !document.hidden;
    canvas.toggleAttribute('data-moving', running);
    if (running) requestAnimationFrame(tick);
}

/* Tocar no painel escolhe o horário; clicar com o mouse já crava. */
const ray = new THREE.Raycaster();

function pick({ clientX, clientY, target: under }) {
    if (booking.stage !== 'choosing' || Math.abs(progress - BOOKING - 0.5) > 0.8 || !under.closest('.booking') || under.closest('.console, a')) return null;
    ray.setFromCamera(new THREE.Vector2(clientX / view.width * 2 - 1, 1 - clientY / view.height * 2), camera);
    const point = ray.ray.intersectPlane(new THREE.Plane(new THREE.Vector3(0, 0, 1), 0), new THREE.Vector3());
    if (!point) return null;
    const [first, second] = world.layout.tracks;
    if (point.y > first + 6 || point.y < second - 5) return null;
    const professional = Object.keys(DAY)[point.y > (first + second) / 2 ? 0 : 1];
    const length = booking.length;
    const distance = (time) => Math.abs(world.layout.start + holeX(time) + length / 10 - point.x);
    const time = freeTimes({ length, professional }).sort((one, other) => distance(one) - distance(other))[0];

    return { professional, time };
}

addEventListener('pointermove', (event) => {
    if (reduced || event.pointerType !== 'mouse') return;
    pointer.x = event.clientX / view.width * 2 - 1;
    pointer.y = event.clientY / view.height * 2 - 1;
    const choice = pick(event);
    booking.preview = choice?.professional === booking.professional ? choice.time : null;
    document.body.classList.toggle('picking', Boolean(choice));
    wake();
});

addEventListener('click', (event) => {
    const choice = pick(event);
    if (!choice) return;
    choose(choice);
    if (event.pointerType === 'mouse') reserve();
});

addEventListener('scroll', wake, { passive: true });
addEventListener('resize', resize);
document.addEventListener('visibilitychange', wake);
new ResizeObserver(() => { measure(); wake(); }).observe(document.querySelector('main'));

resize();
progress = goal();
Object.assign(follow, spot(booking.time));
Object.assign(seat, follow);
aim();
await renderer.compileAsync(scene, camera);
document.documentElement.classList.add('ready');
if (progress < 0.2 && !reduced) {
    animate(INTRO, seatWord);
    animate(INTRO + 0.4, (at) => { intro.zoom = 0.14 * (1 - at) ** 3; });
}
wake();

canvas.addEventListener('webglcontextlost', () => document.documentElement.classList.remove('scene', 'ready'));
