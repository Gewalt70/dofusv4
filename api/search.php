<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Recherche objets</title>

<style>

body{
    font-family: Arial;
    background:#1e1e1e;
    color:white;
    padding:40px;
}

input{
    width:400px;
    padding:10px;
    font-size:18px;
}

.result{
    display:flex;
    align-items:center;
    gap:10px;
    padding:6px;
    border-bottom:1px solid #444;
}

.result img{
    width:26px;
}

.result:hover{
    background:#333;
}

a{
    color:white;
    text-decoration:none;
}

</style>
</head>


<body>

<h2>Recherche objet</h2>

<input id="search" placeholder="Tape un objet..." />

<div id="results"></div>

<script>

let itemsIndex = {};

fetch("../data/items_search.json")
.then(r => r.json())
.then(data => {
    itemsIndex = data;
    console.log("JSON chargé :", Object.keys(data).length);
});

document.getElementById("search").addEventListener("input", function(){

    const query = this.value.toLowerCase();
    const results = document.getElementById("results");

    results.innerHTML = "";

    if(query.length < 2) return;

    let count = 0;

    for(const [id, item] of Object.entries(itemsIndex)){

        if(item.name && item.name.toLowerCase().includes(query)){

            const div = document.createElement("div");
            div.className = "result";

            div.innerHTML = `
                <img src="https://api.dofusdb.fr/img/items/${item.iconId}.png">
                <a href="../public/item.php?id=${id}">
                    ${item.name}
                </a>
            `;

            results.appendChild(div);

            count++;
            if(count > 25) break;
        }
    }

});

</script>

</body>
</html>