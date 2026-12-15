const activeRoomKeys = {};
const keyLoadingPromises = {};

export function getCachedRoomKey(roomId) {
    return activeRoomKeys[roomId];
}

export async function generateRoomKey() {
    return await window.crypto.subtle.generateKey(
        { name: "AES-GCM", length: 256 },
        true, ["encrypt", "decrypt"]
    );
}

export async function encryptRoomKeyForUser(roomKey, userPublicKeyJwk) {
    const rawRoomKey = await window.crypto.subtle.exportKey("raw", roomKey);
    const userPubKey = await window.crypto.subtle.importKey(
        "jwk", userPublicKeyJwk,
        { name: "RSA-OAEP", hash: "SHA-256" },
        true, ["encrypt"]
    );

    const encryptedBytes = await window.crypto.subtle.encrypt(
        { name: "RSA-OAEP" }, userPubKey, rawRoomKey
    );
    return btoa(String.fromCharCode(...new Uint8Array(encryptedBytes)));
}

// Инициализация ключа при входе в чат (с защитой от дублей)
export async function loadAndCacheRoomKey(roomId, encryptedBase64Key) {
    // ключ уже в памяти - отдаем моментально
    if (activeRoomKeys[roomId]) return activeRoomKeys[roomId];

    // другой процесс начал дешифровку этого ключа - просто ждем его результата
    if (keyLoadingPromises[roomId]) return keyLoadingPromises[roomId];

    //предохранитель
    keyLoadingPromises[roomId] = (async () => {
        try {
            const privKeyRaw = localStorage.getItem('v0id_priv');
            if (!privKeyRaw) throw new Error("SYS: Приватный ключ не найден в localStorage");

            const myPrivateKey = await window.crypto.subtle.importKey(
                "jwk", JSON.parse(privKeyRaw),
                { name: "RSA-OAEP", hash: "SHA-256" },
                true, ["decrypt"]
            );

            const binaryString = atob(encryptedBase64Key);
            const encryptedBytes = new Uint8Array([...binaryString].map(char => char.charCodeAt(0)));

            const decryptedRawKey = await window.crypto.subtle.decrypt(
                { name: "RSA-OAEP" }, myPrivateKey, encryptedBytes
            );

            const aesKey = await window.crypto.subtle.importKey(
                "raw", decryptedRawKey,
                { name: "AES-GCM" }, true, ["encrypt", "decrypt"]
            );

            activeRoomKeys[roomId] = aesKey;
            return aesKey;
        } finally {
            delete keyLoadingPromises[roomId]; 
        }
    })();

    return keyLoadingPromises[roomId];
}

//шифрование сообщения
export async function encryptMessageAES(text, roomAesKey) {
    const iv = window.crypto.getRandomValues(new Uint8Array(12));
    const encodedText = new TextEncoder().encode(text);
    const encryptedBytes = await window.crypto.subtle.encrypt(
        { name: "AES-GCM", iv: iv }, roomAesKey, encodedText
    );
    return {
        ciphertext: btoa(String.fromCharCode(...new Uint8Array(encryptedBytes))),
        iv: btoa(String.fromCharCode(...iv))
    };
}

//расшифровка текста
export async function decryptMessageAES(ciphertextBase64, ivBase64, roomAesKey) {
    const ctBytes = new Uint8Array([...atob(ciphertextBase64)].map(char => char.charCodeAt(0)));
    const ivBytes = new Uint8Array([...atob(ivBase64)].map(char => char.charCodeAt(0)));

    const decryptedBytes = await window.crypto.subtle.decrypt(
        { name: "AES-GCM", iv: ivBytes }, roomAesKey, ctBytes
    );
    return new TextDecoder().decode(decryptedBytes);
}

// RSA-пары для устройства
export async function generateKeyPair() {
    const keyPair = await window.crypto.subtle.generateKey(
        { name: "RSA-OAEP", modulusLength: 2048, publicExponent: new Uint8Array([1, 0, 1]), hash: "SHA-256" },
        true, ["encrypt", "decrypt"]
    );
    return {
        publicKeyJwk: await window.crypto.subtle.exportKey("jwk", keyPair.publicKey),
        privateKeyJwk: await window.crypto.subtle.exportKey("jwk", keyPair.privateKey)
    };
}