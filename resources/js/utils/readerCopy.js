export function formatReaderCopy(text, { title, writer, applicationName, origin }) {
    const words = [...text.matchAll(/\S+/gu)];
    const limited = words.length > 50;
    const excerpt = limited
        ? text.slice(0, words[49].index + words[49][0].length).trim()
        : text.trim();

    return {
        limited,
        text: `${excerpt}\n\nSumber: ${applicationName}\nJudul: ${title}\nPenulis: ${writer}\nDomain: ${origin}`,
    };
}
