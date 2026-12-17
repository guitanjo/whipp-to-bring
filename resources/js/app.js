document.addEventListener('livewire:navigated', () => {
    try {
        window.Flux?.applyAppearance(window.localStorage.getItem('flux.appearance') ?? 'system');
    } catch {
        window.Flux?.applyAppearance('system');
    }
});