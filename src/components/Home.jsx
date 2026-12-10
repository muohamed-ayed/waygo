import React from 'react'
import { Link } from 'react-router-dom'
import heroImage from '../assets/hoodies/hero.webp'
import bone from '../assets/hoodies/bone.webp'
import black from '../assets/hoodies/black.webp'
import ecru from '../assets/hoodies/ecru.webp'
import sand from '../assets/hoodies/sand.webp'
import chalk from '../assets/hoodies/chalk.webp'
import cobalt from '../assets/hoodies/cobalt.webp'
import offwhite from '../assets/hoodies/offwhite.webp'
import ash from '../assets/hoodies/ash.webp'

const hoodies = [
  { name: 'Pullover hoodie', colour: 'Bone', price: '$85', image: bone },
  { name: 'Heavy hoodie', colour: 'Black', price: '$85', image: black },
  { name: 'Relaxed hoodie', colour: 'Ecru', price: '$85', image: ecru },
  { name: 'Hooded sweatshirt', colour: 'Sand', price: '$95', image: sand },
  { name: 'Zip hoodie', colour: 'Chalk', price: '$110', image: chalk },
  { name: 'Graphic hoodie', colour: 'Cobalt', price: '$95', image: cobalt },
  { name: 'Boxy hoodie', colour: 'Off white', price: '$85', image: offwhite },
  { name: 'Lounge hoodie', colour: 'Oat', price: '$95', image: ash },
]

function Home() {
  return (
    <div className="page home">
      <div className="hero-full">
        <img src={heroImage} alt="Two heavyweight hoodies, one black and one bone" />
      </div>
      <div className="hero-copy">
        <h1 className="hero-head">Heavyweight hoodies</h1>
        <p className="hero-note">Cotton fleece, cut square, made to fade.</p>
        <Link className="cta" to="/contact">Shop the collection</Link>
      </div>
      <div className="product-grid">
        {hoodies.map((hoodie) => (
          <Link className="product" key={hoodie.colour} to="/contact">
            <div className="product-media">
              <img src={hoodie.image} alt={hoodie.name + ' in ' + hoodie.colour} />
            </div>
            <div className="product-info">
              <div>
                <span className="product-name">{hoodie.name}</span>
                <span className="product-colour">{hoodie.colour}</span>
              </div>
              <span className="product-price">{hoodie.price}</span>
            </div>
          </Link>
        ))}
      </div>
    </div>
  )
}

export default Home
