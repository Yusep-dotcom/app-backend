import { FormEvent } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Checkbox } from "@/components/ui/checkbox";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface WilayahDesaOption {
    id: number;
    nama_desa: string;
    kecamatan: string;
}

interface Props {
    wilayah_desas: WilayahDesaOption[];
}

export default function BalitaCreate({ wilayah_desas }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        wilayah_desa_id: wilayah_desas[0] ? String(wilayah_desas[0].id) : "",
        nik_balita: "",
        nama_balita: "",
        nama_orang_tua: "",
        jenis_kelamin: "Laki-laki",
        tanggal_lahir: "",
        berat_lahir_kg: "",
        asi_eksklusif: true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post("/balitas");
    };

    return (
        <>
            <Head title="Tambah Balita" />
            <div className="p-4">
                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle>Tambah Data Balita</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-2">
                                <Label>Wilayah Desa</Label>
                                <Select
                                    value={data.wilayah_desa_id}
                                    onValueChange={(value) =>
                                        setData("wilayah_desa_id", value)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Wilayah Desa" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {wilayah_desas.map((desa) => (
                                            <SelectItem
                                                key={desa.id}
                                                value={String(desa.id)}
                                            >
                                                {desa.nama_desa} (
                                                {desa.kecamatan})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.wilayah_desa_id && (
                                    <p className="text-sm text-red-600">
                                        {errors.wilayah_desa_id}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>NIK Balita (16 Digit)</Label>
                                <Input
                                    maxLength={16}
                                    placeholder="3207xxxxxxxxxxxx"
                                    value={data.nik_balita}
                                    onChange={(e) =>
                                        setData("nik_balita", e.target.value)
                                    }
                                />
                                {errors.nik_balita && (
                                    <p className="text-sm text-red-600">
                                        {errors.nik_balita}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Nama Balita</Label>
                                <Input
                                    value={data.nama_balita}
                                    onChange={(e) =>
                                        setData("nama_balita", e.target.value)
                                    }
                                />
                                {errors.nama_balita && (
                                    <p className="text-sm text-red-600">
                                        {errors.nama_balita}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Nama Orang Tua / Wali</Label>
                                <Input
                                    value={data.nama_orang_tua}
                                    onChange={(e) =>
                                        setData(
                                            "nama_orang_tua",
                                            e.target.value,
                                        )
                                    }
                                />
                                {errors.nama_orang_tua && (
                                    <p className="text-sm text-red-600">
                                        {errors.nama_orang_tua}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Jenis Kelamin</Label>
                                <Select
                                    value={data.jenis_kelamin}
                                    onValueChange={(value) =>
                                        setData("jenis_kelamin", value)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Laki-laki">
                                            Laki-laki
                                        </SelectItem>
                                        <SelectItem value="Perempuan">
                                            Perempuan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                {errors.jenis_kelamin && (
                                    <p className="text-sm text-red-600">
                                        {errors.jenis_kelamin}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Tanggal Lahir</Label>
                                <Input
                                    type="date"
                                    value={data.tanggal_lahir}
                                    onChange={(e) =>
                                        setData("tanggal_lahir", e.target.value)
                                    }
                                />
                                {errors.tanggal_lahir && (
                                    <p className="text-sm text-red-600">
                                        {errors.tanggal_lahir}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Berat Lahir (kg)</Label>
                                <Input
                                    type="number"
                                    step="0.1"
                                    placeholder="Contoh: 3.2"
                                    value={data.berat_lahir_kg}
                                    onChange={(e) =>
                                        setData(
                                            "berat_lahir_kg",
                                            e.target.value,
                                        )
                                    }
                                />
                                {errors.berat_lahir_kg && (
                                    <p className="text-sm text-red-600">
                                        {errors.berat_lahir_kg}
                                    </p>
                                )}
                            </div>

                            <div className="flex items-center space-x-2">
                                <Checkbox
                                    id="asi_eksklusif"
                                    checked={data.asi_eksklusif}
                                    onCheckedChange={(checked) =>
                                        setData(
                                            "asi_eksklusif",
                                            checked === true,
                                        )
                                    }
                                />
                                <Label htmlFor="asi_eksklusif">
                                    Mendapatkan ASI Eksklusif
                                </Label>
                            </div>

                            <div className="flex gap-2">
                                <Button asChild type="button" variant="outline">
                                    <Link href="/balitas">Kembali</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    Simpan
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

BalitaCreate.layout = {
    breadcrumbs: [
        { title: "Data Balita", href: "/balitas" },
        { title: "Tambah Balita", href: "/balitas/create" },
    ],
};
