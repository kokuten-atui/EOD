export type AuthUser = { name: string };

export type AuthResponse = {
    access_token: string;
    token_type: 'bearer';
    expires_in: number;
    user: AuthUser;
};

export type ValidationErrorResponse = {
    message: string;
    errors: Record<string, string[]>;
};

/** 画面に出すメッセージ。tone は success / message が成功、warning が警告、danger が危険の表示になる。 */
export type GameMessage = {
    tone: 'success' | 'message' | 'warning' | 'danger';
    text: string;
};

export type GameActionResponse = {
    message: GameMessage;
    game: GameIndexProps;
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
