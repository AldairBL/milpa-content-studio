import { Config } from "@remotion/cli/config";
Config.setVideoImageFormat("jpeg");
Config.setOverwriteOutput(true);
// Habilita WebGL estable en Linux headless para renderizar <Penguin3D /> en todos los Reels.
Config.setChromiumOpenGlRenderer("swangle");
