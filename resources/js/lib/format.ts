export const formatUsd = (value: number | string): string => {
    return `$${Number(value).toFixed(2)}`;
};

export const formatKhrRate = (value: number): string => {
    return new Intl.NumberFormat('en-US').format(value);
};

export const formatKhr = (value: number, { symbol = '៛', roundToNearest = 100 }: { symbol?: string; roundToNearest?: number } = {}): string => {
    const rounded = Math.round(value / roundToNearest) * roundToNearest;
    return `${formatKhrRate(rounded)} ${symbol}`;
};

export const formatImageUrl = (imageUrl: string | null): string => {
    if (!imageUrl) return '';
    if (imageUrl.startsWith('http') || imageUrl.startsWith('/')) {
        return imageUrl;
    }
    return `/storage/${imageUrl}`;
};
