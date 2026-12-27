import { router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";

interface Props {
    balitaId: number;
}

export default function DeleteBalitaButton({ balitaId }: Props) {
    const handleDelete = () => {
        if (window.confirm("Yakin ingin menghapus data balita ini?")) {
            router.delete(`/balitas/${balitaId}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <Button variant="destructive" size="sm" onClick={handleDelete}>
            Hapus
        </Button>
    );
}
