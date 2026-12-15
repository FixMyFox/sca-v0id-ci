import { defineStore } from 'pinia';

export const useAudioStore = defineStore('audio', {
    state: () => ({
        currentUrl: null,
        currentName: null,
        isPlaying: false,
        volume: parseFloat(localStorage.getItem('sys_audio_volume')) || 0.7,
    }),
    actions: {
        play(url, name) {
            if (this.currentUrl === url) {
                this.isPlaying = !this.isPlaying;
            } else {
                this.currentUrl = url;
                this.currentName = name;
                this.isPlaying = true;
            }
        },
        // для изменения громкости прям на странице
        setVolume(value) {
            this.volume = value;
            localStorage.setItem('sys_audio_volume', value);
        },
        close() {
            this.currentUrl = null;
            this.isPlaying = false;
            this.currentName = null;
        }
    }
});