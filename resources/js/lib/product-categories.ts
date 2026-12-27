const categoryLabels: Record<string, string> = {
    Accessories: 'Aksesori',
    Boots: 'Sepatu bot',
    Pumps: 'Sepatu hak tinggi',
    Sandals: 'Sandal',
    Shoes: 'Sepatu',
    Sneakers: 'Sepatu kets',
};

export function localizeProductCategory(category: string): string {
    return categoryLabels[category] ?? category;
}
