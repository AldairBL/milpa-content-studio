import { loadFont as loadMontserrat } from "@remotion/google-fonts/Montserrat";
import { loadFont as loadMono } from "@remotion/google-fonts/JetBrainsMono";
import { loadFont as loadUbuntu } from "@remotion/google-fonts/Ubuntu";

loadMontserrat("normal", { weights: ["500", "700", "800"], subsets: ["latin"] });
loadMono("normal", { weights: ["400", "700"], subsets: ["latin"] });
loadUbuntu("normal", { weights: ["400", "500", "700"], subsets: ["latin"] });
