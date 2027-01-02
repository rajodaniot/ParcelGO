const colorText = document.getElementById("parcel_color");
const colorPicker = document.getElementById("color_swatch_picker");

if (colorText && colorPicker) {
    const showRgbColor = () => {
        const match = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(
            colorPicker.value
        );

        if (!match) return;

        const red = parseInt(match[1], 16);
        const green = parseInt(match[2], 16);
        const blue = parseInt(match[3], 16);

        colorText.value = `rgb(${red}, ${green}, ${blue})`;
    };

    colorPicker.addEventListener("input", showRgbColor);
    colorPicker.addEventListener("change", showRgbColor);
}

// for colour pallete to overwrite text field in register parcel