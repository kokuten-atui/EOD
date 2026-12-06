export type FlashMessages = {
    game_success: string | null;
    game_message: string | null;
    game_warning: string | null;
    game_danger: string | null;
};

export type SharedProps = {
    auth: { user: { name: string } | null };
    flash: FlashMessages;
    errors: Record<string, string>;
};

export type BonusOption = { key: string; name: string; detail: string };

export type RunProps = {
    turn: number;
    day: number;
    dayLabel: string;
    nextDayLabel: string;
    hunger: number;
    maxHunger: number;
    hungerPercent: number;
    health: number;
    maxHealth: number;
    healthPercent: number;
    medicineTurns: number;
    passes: number;
    rerollTickets: number;
    maxBag: number;
    maxBagLabel: string;
    bagCount: number;
    bagFull: boolean;
    dangerLuckPercent: number;
    goodLuckPercent: number;
    gameOver: boolean;
    endReason: string | null;
    endDescription: string | null;
};

export type BagItem = { slot: number; category: string; name: string; description: string | null; meta: string };
export type RecipeEntry = { label: string; crafted: boolean };
export type RecipeGroup = { ingredientCount: number; patternCount: number; recipes: RecipeEntry[] };
export type CraftedItem = { name: string; category: string };
export type SurvivalRecordEntry = { survivalDays: number; endReason: string | null };
export type LogEntry = { number: string; tone: string; text: string };

export type GameIndexProps = {
    run: RunProps;
    currentItem: { name: string; description: string | null } | null;
    pendingBonusDay: number | null;
    pendingBonusLabel: string | null;
    nextBonusLabel: string;
    bonusOptions: BonusOption[];
    bagItems: BagItem[];
    recipeSummary: { twoIngredientCount: number; threeIngredientCount: number };
    recipeGroups: RecipeGroup[];
    craftedItems: CraftedItem[];
    survivalRecords: SurvivalRecordEntry[];
    logs: LogEntry[];
};
